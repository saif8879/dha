<?php

namespace App\Services\Privacy;

use App\Models\AccountDeletionRequest;
use App\Models\User;
use App\Services\Commerce\BrandAmbassadorMarketplaceService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Erases an account once its 30-day grace period is over (owner decisions, 10 Dec 2026).
 *
 * WHAT happens to each table is not decided here: it is listed in ErasureMap. This class
 * only carries the list out, for one deletion request at a time:
 *
 *   scheduled --claim--> processing --database erased + files removed--> completed
 *                             |
 *                             +--something went wrong--> failed (safe to run again)
 *
 *  - All database changes of one request happen in ONE transaction: either the whole
 *    account is erased or nothing is.
 *  - Files and provider sessions cannot be part of a transaction, so the transaction saves
 *    a to-do list (account_deletion_cleanup_tasks) that is worked off afterwards and again
 *    on the next run if a file store or provider was unreachable.
 *  - Every step can be repeated: an account or business that is already marked "deleted"
 *    is skipped.
 *  - A request that was already on its way while the account was being erased (an incoming
 *    WhatsApp message, a click by a staff member) can still write a row a moment later.
 *    sweep() removes such late rows; the command runs it right after the erasure and again
 *    on the following days.
 */
class AccountErasureService
{
    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const DELETED_USER_NAME = 'Deleted user';

    /** The only step names ErasureMap may refer to ("before" and "handler"). */
    private const STEPS = [
        'queueOutboundMediaFolders', 'queueWhatsappLogout', 'queueGoogleRevoke', 'whatsappWebhookEvents', 'socialWebhookEvents', 'businessNotifications',
    ];

    /** Cleanup to-do lines collected while the transaction runs. */
    private array $tasks = [];

    /** The request being worked on (the webhook step needs its saved WhatsApp instance names). */
    private int $requestId = 0;

    /** WhatsApp instance names and phone ids found while erasing; saved for later sweeps. */
    private array $whatsappLinks = ['instances' => [], 'phone_ids' => []];

    private PersonalDataScrubber $scrubber;

    public function __construct(private readonly ErasureCleanupRunner $cleanup) {}

    /**
     * Requests whose grace period is over, plus requests a previous run could not finish.
     *
     * @return Collection<int, AccountDeletionRequest>
     */
    public function dueRequests(bool $includeFailed = false, int $limit = 50): Collection
    {
        $waiting = [AccountDeletionService::STATUS_SCHEDULED];
        if ($includeFailed) {
            $waiting[] = self::STATUS_FAILED;
        }

        return AccountDeletionRequest::query()
            ->where(function ($query) use ($waiting) {
                $query->where(fn ($due) => $due->whereIn('status', $waiting)->where('scheduled_deletion_at', '<=', now()))
                    ->orWhere('status', self::STATUS_PROCESSING);
            })
            ->orderBy('scheduled_deletion_at')->orderBy('id')
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * Erase one request. Returns null when there was nothing to do (the request was
     * cancelled or is not due), otherwise a summary without personal data.
     * Throws when something failed; the caller records that with markFailed().
     */
    public function process(AccountDeletionRequest $request, bool $retryFailed = false): ?array
    {
        if (! $this->claim($request, $retryFailed)) {
            return null;
        }

        $summary = DB::transaction(fn () => $this->eraseInTransaction((int) $request->id));
        if ($summary === null) {
            return null;
        }
        if ($summary['ambassadors_released'] > 0) {
            app(BrandAmbassadorMarketplaceService::class)->forget();
        }

        $left = $this->cleanup->run((int) $request->id);
        if ($left > 0) {
            throw new ErasureCleanupPending($left);
        }

        $completed = AccountDeletionRequest::query()->whereKey($request->id)->where('status', self::STATUS_PROCESSING)
            ->update(['status' => self::STATUS_COMPLETED, 'completed_at' => now(), 'failure_reason' => null, 'updated_at' => now()]);
        if ($completed) {
            $this->audit($request, 'account_deletion.completed', ['status' => self::STATUS_COMPLETED]);
        }

        return $summary;
    }

    /** Record a failure without storing personal data: only the kind of error is kept. */
    public function markFailed(AccountDeletionRequest $request, \Throwable $e): void
    {
        $reason = $e instanceof ErasureCleanupPending || $e instanceof ErasureBlocked
            ? $e->getMessage()
            : 'Erasing stopped with an error ('.class_basename($e).'). It is safe to run again.';

        AccountDeletionRequest::query()->whereKey($request->id)
            ->whereIn('status', [AccountDeletionService::STATUS_SCHEDULED, self::STATUS_PROCESSING, self::STATUS_FAILED])
            ->update(['status' => self::STATUS_FAILED, 'failure_reason' => mb_substr($reason, 0, 255), 'updated_at' => now()]);
    }

    /**
     * Completed requests that still get a sweep: those finished in the last few days, and
     * any with cleanup work left over.
     *
     * @return Collection<int, AccountDeletionRequest>
     */
    public function sweepCandidates(int $limit = 200): Collection
    {
        return AccountDeletionRequest::query()
            ->where('status', self::STATUS_COMPLETED)
            ->where(function ($query) {
                $query->where('completed_at', '>=', now()->subDays($this->sweepDays()))
                    ->orWhereIn('id', DB::table(ErasureCleanupRunner::TABLE)
                        ->where('kind', '!=', ErasureCleanupRunner::SWEEP_REFERENCE)->select('account_deletion_request_id'));
            })
            ->orderBy('id')->limit(max(1, $limit))->get();
    }

    /**
     * Remove rows that were written for an already erased account by a request that was
     * still running while it was erased. Only tables the map deletes are touched, and only
     * for an account that is already marked deleted. Returns the number of rows removed.
     */
    public function sweep(AccountDeletionRequest $request): int
    {
        $removed = DB::transaction(function () use ($request) {
            $user = DB::table('users')->where('id', $request->user_id)->first();
            if (! $user || $user->status !== 'deleted') {
                return 0;
            }
            $this->begin((int) $request->id, new PersonalDataScrubber);
            $removed = 0;
            $businesses = DB::table('businesses')->where('owner_user_id', $user->id)->where('status', 'deleted')->orderBy('id')
                ->get(['id', 'public_id']);
            if ($businesses->isNotEmpty()) {
                $businessIds = $businesses->pluck('id')->all();
                foreach (ErasureMap::business() as $table => $entry) {
                    if ($entry['action'] !== ErasureMap::DELETE) {
                        continue;
                    }
                    $removed += isset($entry['handler'])
                        ? $this->step($entry['handler'], $businesses, true)
                        : $this->apply($table, $entry, $entry['column'] ?? 'business_id', $this->businessScope($table, $businessIds));
                }
            }
            foreach (ErasureMap::user() as $key => $entry) {
                if ($entry['action'] !== ErasureMap::DELETE) {
                    continue;
                }
                [$table, $column] = explode('.', $key, 2);
                $removed += $this->apply($table, $entry, $column, $this->userScope($key, (int) $user->id));
            }
            $this->saveTasks((int) $request->id, false);
            if ($removed > 0) {
                $this->audit($request, 'account_deletion.swept', ['late_rows_removed' => $removed]);
            }

            return $removed;
        });
        $this->cleanup->run((int) $request->id);

        return $removed;
    }

    /** Drop the saved WhatsApp instance names once a request is past its sweep period. */
    public function forgetOldSweepReferences(): int
    {
        return DB::table(ErasureCleanupRunner::TABLE)
            ->where('kind', ErasureCleanupRunner::SWEEP_REFERENCE)
            ->whereIn('account_deletion_request_id', AccountDeletionRequest::query()
                ->where('status', self::STATUS_COMPLETED)->where('completed_at', '<', now()->subDays($this->sweepDays()))->select('id'))
            ->delete();
    }

    private function sweepDays(): int
    {
        return max(1, (int) config('privacy.deletion_sweep_days', 3));
    }

    private function begin(int $requestId, PersonalDataScrubber $scrubber): void
    {
        $this->requestId = $requestId;
        $this->scrubber = $scrubber;
        $this->tasks = [];
        $this->whatsappLinks = ['instances' => [], 'phone_ids' => []];
    }

    /**
     * What a real run would touch, without changing anything (for --dry-run).
     *
     * @return array{user_id:int,user_already_erased:bool,businesses:int,tables:list<array{table:string,action:string,rows:int}>}
     */
    public function preview(AccountDeletionRequest $request): array
    {
        $user = DB::table('users')->where('id', $request->user_id)->first();
        $businesses = $user ? $this->ownedBusinesses((int) $user->id, false) : collect();
        $tables = [];

        if ($businesses->isNotEmpty()) {
            foreach (ErasureMap::business() as $table => $entry) {
                $rows = isset($entry['handler'])
                    ? $this->step($entry['handler'], $businesses, false)
                    : $this->businessScope($table, $businesses->pluck('id')->all())->count();
                $tables[] = ['table' => $table, 'action' => $entry['action'], 'rows' => (int) $rows];
            }
        }
        $userErased = ! $user || $user->status === 'deleted';
        if (! $userErased) {
            foreach (ErasureMap::user() as $key => $entry) {
                if ($entry['action'] === ErasureMap::KEEP) {
                    continue;
                }
                $tables[] = ['table' => $key, 'action' => $entry['action'], 'rows' => (int) $this->userScope($key, (int) $user->id)->count()];
            }
            $tables[] = ['table' => 'users', 'action' => ErasureMap::ANONYMIZE, 'rows' => 1];
        }

        return [
            'user_id' => (int) $request->user_id,
            'user_already_erased' => $userErased,
            'businesses' => $businesses->count(),
            'tables' => array_values(array_filter($tables, fn (array $row) => $row['rows'] > 0)),
        ];
    }

    // ---------------------------------------------------------------------------------------
    // Claim + transaction
    // ---------------------------------------------------------------------------------------

    /**
     * Move a due request to "processing" in one statement. A request the user cancelled a
     * moment ago no longer matches and is left alone; once it is claimed it cannot be
     * cancelled any more (cancel only accepts "scheduled").
     */
    private function claim(AccountDeletionRequest $request, bool $retryFailed): bool
    {
        $waiting = [AccountDeletionService::STATUS_SCHEDULED];
        if ($retryFailed) {
            $waiting[] = self::STATUS_FAILED;
        }
        $claimed = AccountDeletionRequest::query()->whereKey($request->id)
            ->whereIn('status', $waiting)->where('scheduled_deletion_at', '<=', now())
            ->update(['status' => self::STATUS_PROCESSING, 'failure_reason' => null, 'updated_at' => now()]);
        if ($claimed) {
            return true;
        }

        // Already "processing": an earlier run stopped half-way (crash, or files left to remove).
        return AccountDeletionRequest::query()->whereKey($request->id)->value('status') === self::STATUS_PROCESSING;
    }

    private function eraseInTransaction(int $requestId): ?array
    {
        // Row lock + second status check: nothing is erased unless this request is still ours.
        $request = AccountDeletionRequest::query()->whereKey($requestId)->lockForUpdate()->first();
        if (! $request || $request->status !== self::STATUS_PROCESSING) {
            return null;
        }

        $counts = [ErasureMap::DELETE => 0, ErasureMap::ANONYMIZE => 0, ErasureMap::NULLIFY => 0];
        $user = DB::table('users')->where('id', $request->user_id)->lockForUpdate()->first();
        $userPending = $user && $user->status !== 'deleted';
        if ($userPending && $user->platform_role === 'super_admin') {
            // Part 1 already refuses such a request; this covers a user promoted during the grace period.
            throw new ErasureBlocked('Super admin accounts are not erased automatically.');
        }

        $businesses = $user ? $this->ownedBusinesses((int) $user->id, true) : collect();
        $this->begin($requestId, new PersonalDataScrubber($this->identifiers($user, $businesses)));
        $ambassadorsReleased = 0;

        if ($businesses->isNotEmpty()) {
            $businessIds = $businesses->pluck('id')->all();
            foreach (ErasureMap::business() as $table => $entry) {
                $rows = isset($entry['handler'])
                    ? $this->step($entry['handler'], $businesses, true)
                    : $this->apply($table, $entry, $entry['column'] ?? 'business_id', $this->businessScope($table, $businessIds));
                if ($entry['action'] !== ErasureMap::KEEP) {
                    $counts[$entry['action']] += $rows;
                }
                if ($table === 'brand_ambassadors') {
                    $ambassadorsReleased = $rows;
                }
            }
        }

        if ($userPending) {
            foreach (ErasureMap::user() as $key => $entry) {
                if ($entry['action'] === ErasureMap::KEEP) {
                    continue;
                }
                [$table, $column] = explode('.', $key, 2);
                $counts[$entry['action']] += $this->apply($table, $entry, $column, $this->userScope($key, (int) $user->id));
            }
            $this->eraseUserRow($user);
            $counts[ErasureMap::ANONYMIZE]++;
        }

        // The free-text reason may say anything about the person; the dates and status stay.
        $request->forceFill([
            'reason' => null,
            'scope' => $businesses->isNotEmpty() ? 'account_and_businesses' : $request->scope,
        ])->save();

        $this->saveTasks($requestId, true);
        $summary = [
            'user_erased' => $userPending,
            'businesses_erased' => $businesses->count(),
            'rows_deleted' => $counts[ErasureMap::DELETE],
            'rows_anonymized' => $counts[ErasureMap::ANONYMIZE] + $counts[ErasureMap::NULLIFY],
            'cleanup_tasks' => count($this->tasks),
            'ambassadors_released' => $ambassadorsReleased,
        ];
        if ($userPending || $businesses->isNotEmpty()) {
            // Written in the same transaction: this line exists exactly when data was erased.
            $this->audit($request, 'account_deletion.erased', array_diff_key($summary, ['ambassadors_released' => true]));
        }
        $this->tasks = [];

        return $summary;
    }

    /**
     * Businesses owned by the user right now (ownership at erasing time decides, not what the
     * request said 30 days ago). A business that is already erased is skipped.
     */
    private function ownedBusinesses(int $userId, bool $lock): Collection
    {
        $query = DB::table('businesses')->where('owner_user_id', $userId)->where('status', '!=', 'deleted')->orderBy('id');

        return ($lock ? $query->lockForUpdate() : $query)
            ->get(['id', 'public_id', 'name', 'legal_name', 'email', 'phone', 'website_url']);
    }

    /** Known details of the account, used to find copies of them in kept records. */
    private function identifiers(?object $user, Collection $businesses): array
    {
        $values = [];
        if ($user) {
            $values = [$user->email, $user->mobile, $user->name === self::DELETED_USER_NAME ? null : $user->name];
            if (filled($user->mobile)) {
                $values[] = $user->mobile_country_code.$user->mobile;
            }
        }
        foreach ($businesses as $business) {
            array_push($values, $business->name, $business->legal_name, $business->email, $business->phone);
        }

        return $values;
    }

    // ---------------------------------------------------------------------------------------
    // Carrying out one entry of the map
    // ---------------------------------------------------------------------------------------

    private function businessScope(string $table, array $businessIds): Builder
    {
        $map = ErasureMap::business();
        $entry = $map[$table];
        $column = $entry['column'] ?? 'business_id';
        $query = DB::table($table);
        if (isset($entry['via'])) {
            return $query->whereIn($table.'.'.$column, $this->businessScope($entry['via'], $businessIds)->select($entry['via'].'.id'));
        }

        return $query->whereIn($table.'.'.$column, $businessIds);
    }

    private function userScope(string $key, int $userId): Builder
    {
        $entry = ErasureMap::user()[$key];
        [$table, $column] = explode('.', $key, 2);
        $query = DB::table($table);
        if (isset($entry['via'])) {
            $parentTable = explode('.', $entry['via'], 2)[0];

            return $query->whereIn($table.'.'.$column, $this->userScope($entry['via'], $userId)->select($parentTable.'.id'));
        }
        if (isset($entry['morph'])) {
            // Polymorphic link: the id column may be text, so compare as text.
            return $query->where($table.'.'.$entry['morph'], (new User)->getMorphClass())->where($table.'.'.$column, (string) $userId);
        }

        return $query->where($table.'.'.$column, $userId);
    }

    /** @return int number of rows deleted or changed */
    private function apply(string $table, array $entry, string $column, Builder $scope): int
    {
        if (isset($entry['before'])) {
            $this->step($entry['before'], clone $scope);
        }
        $this->collectStorage($table, $entry, $scope);

        return match ($entry['action']) {
            ErasureMap::DELETE => (clone $scope)->delete(),
            ErasureMap::NULLIFY => (clone $scope)->update([$column => null]),
            ErasureMap::ANONYMIZE => $this->anonymize($table, $entry, $scope),
            default => 0,
        };
    }

    /** Run a step named in the map. Only the names listed in STEPS are accepted. */
    private function step(string $name, mixed ...$arguments): mixed
    {
        if (! in_array($name, self::STEPS, true)) {
            throw new \LogicException('Unknown erasure step: '.$name);
        }

        return $this->{$name}(...$arguments);
    }

    private function anonymize(string $table, array $entry, Builder $scope): int
    {
        $set = $entry['set'] ?? [];
        $fill = $entry['fill'] ?? [];
        $json = $entry['json'] ?? [];
        $text = $entry['text'] ?? [];
        $paths = $entry['paths'] ?? [];
        $now = now()->toDateTimeString();
        $perRow = $json || $text || $paths
            || collect([...$set, ...$fill])->contains(fn ($value) => is_string($value) && preg_match('/\{(id|public_id)\}/', $value));

        if (! $perRow) {
            $resolve = fn ($value) => $value === '{now}' ? $now : $value;
            $rows = (clone $scope)->count();
            foreach ($fill as $column => $value) {
                (clone $scope)->whereNull($table.'.'.$column)->update([$column => $resolve($value)]);
            }
            if ($set) {
                (clone $scope)->update(array_map($resolve, $set));
            }

            return $rows;
        }

        $needsPublicId = collect([...$set, ...$fill])->contains(fn ($value) => is_string($value) && str_contains($value, '{public_id}'));
        $select = array_values(array_unique(array_merge(['id'], $needsPublicId ? ['public_id'] : [], array_keys($fill), $json, $text, $paths)));
        // Ids are read first: an update may move a row out of the scope while we loop.
        $ids = (clone $scope)->orderBy($table.'.id')->pluck($table.'.id');
        foreach ($ids->chunk(500) as $chunk) {
            foreach (DB::table($table)->whereIn('id', $chunk->all())->get($select) as $row) {
                $resolve = fn ($value) => is_string($value)
                    ? str_replace(['{id}', '{public_id}', '{now}'], [(string) $row->id, (string) ($row->public_id ?? ''), $now], $value)
                    : $value;
                $update = array_map($resolve, $set);
                foreach ($fill as $column => $value) {
                    if ($row->{$column} === null) {
                        $update[$column] = $resolve($value);
                    }
                }
                foreach ($json as $column) {
                    $clean = $this->scrubber->scrubJson($row->{$column});
                    if ($clean !== $row->{$column}) {
                        $update[$column] = $clean;
                    }
                }
                foreach ($text as $column) {
                    $clean = $this->scrubber->redactText($row->{$column});
                    if ($clean !== $row->{$column}) {
                        $update[$column] = $clean;
                    }
                }
                foreach ($paths as $column) {
                    // Keep where the action happened, drop the query string (search words, emails).
                    $clean = $row->{$column} === null ? null : $this->scrubber->redactText(strtok((string) $row->{$column}, '?') ?: null);
                    if ($clean !== $row->{$column}) {
                        $update[$column] = $clean;
                    }
                }
                if ($update) {
                    DB::table($table)->where('id', $row->id)->update($update);
                }
            }
        }

        return $ids->count();
    }

    // ---------------------------------------------------------------------------------------
    // Steps named in the map ("before" and "handler")
    // ---------------------------------------------------------------------------------------

    /** Media sent from the inbox is stored in one public folder per chat. */
    private function queueOutboundMediaFolders(Builder $messages): void
    {
        $conversationIds = $messages->whereNotNull('whatsapp_messages.media_url')->distinct()->pluck('whatsapp_messages.conversation_id');
        foreach ($conversationIds->chunk(500) as $chunk) {
            foreach (DB::table('whatsapp_conversations')->whereIn('id', $chunk->all())->pluck('public_id') as $publicId) {
                $this->queueDirectory('public', 'whatsapp/outbound/'.$publicId);
            }
        }
    }

    /** The WhatsApp session lives at the provider: it must be logged out there, not only here. */
    private function queueWhatsappLogout(Builder $accounts): void
    {
        foreach ($accounts->where('whatsapp_accounts.provider', 'evolution')->get(['waba_id', 'settings']) as $account) {
            foreach ($this->instanceNames($account) as $instance) {
                $this->tasks[] = ['kind' => ErasureCleanupRunner::WHATSAPP_LOGOUT, 'disk' => null, 'target' => $instance];
            }
        }
    }

    /** The stored value is already encrypted with the app key; it is handed over as it is. */
    private function queueGoogleRevoke(Builder $connections): void
    {
        foreach ($connections->pluck('refresh_token') as $encrypted) {
            if (filled($encrypted)) {
                $this->tasks[] = ['kind' => ErasureCleanupRunner::GOOGLE_REVOKE, 'disk' => null, 'target' => (string) $encrypted];
            }
        }
    }

    /**
     * whatsapp_webhook_events has no business column. An event belongs to a business through
     * the provider instance named in its payload (Evolution) or through phone_number_id.
     * Ids are read first and rows are then deleted by id, so this large table is never
     * locked as a whole while new messages keep arriving.
     */
    private function whatsappWebhookEvents(Collection $businesses, bool $execute): int
    {
        $accounts = DB::table('whatsapp_accounts')->whereIn('business_id', $businesses->pluck('id')->all())
            ->get(['provider', 'waba_id', 'phone_number_id', 'settings']);
        $instances = [];
        $phoneIds = [];
        foreach ($accounts as $account) {
            array_push($instances, ...$this->instanceNames($account));
            if (filled($account->phone_number_id) && ! str_starts_with((string) $account->phone_number_id, 'deleted-')) {
                $phoneIds[] = (string) $account->phone_number_id;
            }
        }
        if ($execute) {
            // After the erasure the account rows no longer carry these names. They are saved with
            // the request so a later sweep can still find events that arrived in the meantime.
            foreach (DB::table(ErasureCleanupRunner::TABLE)->where('account_deletion_request_id', $this->requestId)
                ->where('kind', ErasureCleanupRunner::SWEEP_REFERENCE)->pluck('target') as $saved) {
                $saved = json_decode((string) $saved, true) ?: [];
                array_push($instances, ...array_map('strval', $saved['instances'] ?? []));
                array_push($phoneIds, ...array_map('strval', $saved['phone_ids'] ?? []));
            }
        }
        $instances = array_values(array_unique($instances));
        $phoneIds = array_values(array_unique($phoneIds));
        if (! $instances && ! $phoneIds) {
            return 0;
        }
        if ($execute) {
            $this->whatsappLinks = ['instances' => $instances, 'phone_ids' => $phoneIds];
        }
        $query = DB::table('whatsapp_webhook_events')->where(function ($where) use ($instances, $phoneIds) {
            if ($phoneIds) {
                $where->whereIn('phone_number_id', $phoneIds);
            }
            if ($instances) {
                $where->orWhereIn('payload->instance', $instances);
            }
        });

        return $execute ? $this->deleteById($query, 'whatsapp_webhook_events') : $query->count();
    }

    /** Instagram and Threads events name the account (Instagram or Threads id), not the business. */
    private function socialWebhookEvents(Collection $businesses, bool $execute): int
    {
        $ids = [];
        foreach (DB::table('social_connections')->whereIn('business_id', $businesses->pluck('id')->all())
            ->get(['provider', 'provider_user_id', 'alt_user_id']) as $connection) {
            foreach ([$connection->provider_user_id, $connection->alt_user_id] as $id) {
                if (filled($id)) {
                    $ids[$connection->provider][] = (string) $id;
                }
            }
        }
        if (! $ids) {
            return 0;
        }
        $query = DB::table('social_webhook_events')->where(function ($where) use ($ids) {
            foreach ($ids as $provider => $accountIds) {
                $where->orWhere(fn ($one) => $one->where('provider', $provider)->whereIn('account_id', array_values(array_unique($accountIds))));
            }
        });

        return $execute ? $this->deleteById($query, 'social_webhook_events') : $query->count();
    }

    /** Notifications carry the business public id inside their JSON data, for any staff member. */
    private function businessNotifications(Collection $businesses, bool $execute): int
    {
        $query = DB::table('notifications')->whereIn('data->business_id', $businesses->pluck('public_id')->all());

        return $execute ? $this->deleteById($query, 'notifications') : $query->count();
    }

    /**
     * Find matching rows with plain reads, 1000 ids at a time, and delete them by id.
     * Only the rows that are really removed get locked.
     */
    private function deleteById(Builder $query, string $table): int
    {
        $deleted = 0;
        $last = null;
        do {
            $ids = (clone $query)->when($last !== null, fn (Builder $page) => $page->where($table.'.id', '>', $last))
                ->orderBy($table.'.id')->limit(1000)->pluck($table.'.id');
            if ($ids->isEmpty()) {
                break;
            }
            $deleted += DB::table($table)->whereIn('id', $ids->all())->delete();
            $last = $ids->last();
        } while ($ids->count() === 1000);

        return $deleted;
    }

    /** @return list<string> */
    private function instanceNames(object $account): array
    {
        if (($account->provider ?? 'evolution') !== 'evolution') {
            return [];
        }
        $settings = is_string($account->settings) ? json_decode($account->settings, true) : null;
        $names = [(string) $account->waba_id, (string) data_get($settings, 'instance_name')];

        return array_values(array_unique(array_filter($names, fn (string $name) => $name !== '' && ! str_starts_with($name, 'deleted-'))));
    }

    // ---------------------------------------------------------------------------------------
    // The user row itself
    // ---------------------------------------------------------------------------------------

    private function eraseUserRow(object $user): void
    {
        // One-time codes are also stored by destination (a login attempt before the user was known).
        $destinations = array_values(array_filter([
            $user->email, $user->mobile, filled($user->mobile) ? $user->mobile_country_code.$user->mobile : null,
        ], fn ($value) => filled($value)));
        if ($destinations) {
            DB::table('otp_requests')->whereIn('destination', $destinations)->delete();
        }

        $this->queueFile('public', $user->avatar_path);

        // Email and mobile become empty (NULL), so the unique indexes let the same email or
        // mobile register again as a brand-new account. Columns that cannot be empty get a
        // neutral default. The row itself stays: kept tax records still point at it.
        $now = now();
        DB::table('users')->where('id', $user->id)->update([
            'name' => self::DELETED_USER_NAME,
            'email' => null,
            'mobile' => null,
            'mobile_country_code' => '+91',
            'password' => null,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'email_verified_at' => null,
            'mobile_verified_at' => null,
            'avatar_path' => null,
            'preferred_language_id' => null,
            'timezone' => 'Asia/Kolkata',
            'platform_role' => 'user',
            'status' => 'deleted',
            'last_login_at' => null,
            'last_login_ip' => null,
            'onboarding_completed_at' => null,
            'remember_token' => null,
            'updated_at' => $now,
            'deleted_at' => $user->deleted_at ?? $now,
        ]);
    }

    // ---------------------------------------------------------------------------------------
    // Storage to-do list
    // ---------------------------------------------------------------------------------------

    private function collectStorage(string $table, array $entry, Builder $scope): void
    {
        foreach ($entry['files'] ?? [] as [$disk, $column]) {
            (clone $scope)->whereNotNull($table.'.'.$column)->orderBy($table.'.id')->select($table.'.id', $table.'.'.$column)
                ->chunk(1000, function ($rows) use ($disk, $column) {
                    foreach ($rows as $row) {
                        $this->queueFile($disk, $row->{$column});
                    }
                });
        }
        if (! empty($entry['directories'])) {
            $columns = Schema::hasColumn($table, 'public_id') ? [$table.'.id', $table.'.public_id'] : [$table.'.id'];
            foreach ((clone $scope)->get($columns) as $row) {
                foreach ($entry['directories'] as [$disk, $pattern]) {
                    if (str_contains($pattern, '{public_id}') && blank($row->public_id ?? null)) {
                        continue;
                    }
                    $this->queueDirectory($disk, str_replace(['{id}', '{public_id}'], [(string) $row->id, (string) ($row->public_id ?? '')], $pattern));
                }
            }
        }
    }

    private function queueFile(string $disk, ?string $path): void
    {
        $path = $this->safePath($path);
        if ($path !== null) {
            $this->tasks[] = ['kind' => ErasureCleanupRunner::FILE, 'disk' => $disk, 'target' => $path];
        }
    }

    private function queueDirectory(string $disk, string $path): void
    {
        $path = $this->safePath($path);
        // A folder is only removed when it is clearly "<area>/<id>...": never a whole storage area.
        if ($path !== null && preg_match('#^[A-Za-z0-9._-]+(/[A-Za-z0-9._-]+)+$#', $path)) {
            $this->tasks[] = ['kind' => ErasureCleanupRunner::DIRECTORY, 'disk' => $disk, 'target' => $path];
        }
    }

    /**
     * A stored value is only treated as one of our files when it is a plain relative path:
     * no web address, no "..", not inside a folder that the platform shares between businesses.
     */
    private function safePath(?string $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '' || strlen($path) > 1000 || str_contains($path, '://') || str_contains($path, '\\')
            || str_starts_with($path, '/') || str_starts_with($path, 'data:')) {
            return null;
        }
        $segments = explode('/', $path);
        if (in_array('..', $segments, true) || in_array('.', $segments, true) || in_array('', $segments, true)) {
            return null;
        }
        foreach (ErasureMap::SHARED_STORAGE_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return null;
            }
        }

        return $path;
    }

    private function saveTasks(int $requestId, bool $withSweepReference): void
    {
        $now = now();
        $tasks = collect($this->tasks);
        if ($withSweepReference && ($this->whatsappLinks['instances'] || $this->whatsappLinks['phone_ids'])) {
            $tasks->push(['kind' => ErasureCleanupRunner::SWEEP_REFERENCE, 'disk' => null, 'target' => json_encode($this->whatsappLinks)]);
        }
        $unique = $tasks->unique(fn (array $task) => $task['kind'].'|'.$task['disk'].'|'.$task['target'])->values();
        foreach ($unique->chunk(500) as $chunk) {
            DB::table(ErasureCleanupRunner::TABLE)->insert($chunk->map(fn (array $task) => $task + [
                'account_deletion_request_id' => $requestId, 'attempts' => 0, 'created_at' => $now, 'updated_at' => $now,
            ])->all());
        }
        $this->tasks = $unique->all();
    }

    /** Audit line without personal data: ids, status and row counts only. */
    private function audit(AccountDeletionRequest $request, string $event, array $values): void
    {
        DB::table('audit_logs')->insert([
            'business_id' => null,
            'user_id' => $request->user_id,
            'event' => $event,
            'auditable_type' => 'account_deletion_request',
            'auditable_id' => $request->public_id,
            'new_values' => json_encode($values + ['scope' => $request->scope]),
            'url' => 'artisan privacy:process-deletions',
            'created_at' => now(),
        ]);
    }
}
