<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Privacy\ErasureMap;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Puts one row into EVERY table that ErasureMap lists for a business and then erases the
 * account for real. This proves, against real foreign keys, that the whole list can be
 * carried out and that each table ends up as the list says (gone, or kept).
 */
class AccountErasureCoverageTest extends TestCase
{
    use RefreshDatabase;

    /** Values the generic filler cannot guess. */
    private const OVERRIDES = [
        'whatsapp_accounts' => ['provider' => 'evolution', 'settings' => null, 'connection_status' => 'connected'],
        'business_user' => ['employment_status' => 'active'],
    ];

    /** @var array<string, int|string> table => id of the row this test created */
    private array $created = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake(['oauth2.googleapis.com/*' => Http::response([], 200)]);
    }

    public function test_every_table_of_an_erased_business_ends_up_as_the_map_says(): void
    {
        $owner = $this->makeUser('Coverage Owner');
        $businessId = $this->makeBusinessRow($owner);
        $this->fillEveryBusinessTable($businessId, $owner);
        $this->deletionRequest($owner);

        $this->artisan('privacy:process-deletions')->assertExitCode(0);

        $this->assertSame('completed', DB::table('account_deletion_requests')->where('user_id', $owner->id)->value('status'),
            (string) DB::table('account_deletion_requests')->where('user_id', $owner->id)->value('failure_reason'));

        $map = ErasureMap::business();
        foreach ($map as $table => $entry) {
            if (! isset($this->created[$table])) {
                continue;
            }
            $exists = DB::table($table)->where($this->keyColumn($table), $this->created[$table])->exists();
            if ($entry['action'] === ErasureMap::DELETE) {
                $this->assertFalse($exists, "$table: the row of the erased business must be gone");
            } else {
                $this->assertTrue($exists, "$table: the row must be kept ({$entry['action']})");
            }
        }

        // Independent of the list above: no table may still hold rows of this business,
        // except the ones the map keeps on purpose.
        foreach (array_column(Schema::getTables(), 'name') as $table) {
            if (! Schema::hasColumn($table, 'business_id') || ($map[$table]['action'] ?? null) !== ErasureMap::DELETE) {
                continue;
            }
            $this->assertSame(0, DB::table($table)->where('business_id', $businessId)->count(), "$table still has rows of the erased business");
        }
        $this->assertSame('deleted', DB::table('businesses')->where('id', $businessId)->value('status'));
        $this->assertSame('deleted', DB::table('users')->where('id', $owner->id)->value('status'));
        $this->assertNull(DB::table('brand_ambassadors')->where('id', $this->created['brand_ambassadors'])->value('purchased_by_business_id'));
        $this->assertSame(0, DB::table('account_deletion_cleanup_tasks')->where('kind', '!=', 'sweep_reference')->count());
    }

    public function test_every_user_link_follows_the_map_when_a_staff_member_of_another_business_is_erased(): void
    {
        $owner = $this->makeUser('Coverage Owner');
        $staff = $this->makeUser('Coverage Staff');
        $businessId = $this->makeBusinessRow($owner);
        // Every user column in every business table points at the staff member.
        $this->fillEveryBusinessTable($businessId, $staff);
        $this->fillUserTables($staff);
        $this->deletionRequest($staff);

        $this->artisan('privacy:process-deletions')->assertExitCode(0);

        $this->assertSame('completed', DB::table('account_deletion_requests')->where('user_id', $staff->id)->value('status'),
            (string) DB::table('account_deletion_requests')->where('user_id', $staff->id)->value('failure_reason'));
        $this->assertSame('deleted', DB::table('users')->where('id', $staff->id)->value('status'));

        foreach (ErasureMap::user() as $key => $entry) {
            [$table, $column] = explode('.', $key, 2);
            if (isset($entry['via'])) {
                continue; // child rows are checked through their parent below
            }
            $query = DB::table($table)->where($column, isset($entry['morph']) ? (string) $staff->id : $staff->id);
            if (isset($entry['morph'])) {
                $query->where($entry['morph'], (new User)->getMorphClass());
            }
            $rows = $query->count();
            if (in_array($entry['action'], [ErasureMap::DELETE, ErasureMap::NULLIFY], true)) {
                $this->assertSame(0, $rows, "$key must no longer point at the erased user ({$entry['action']})");
            }
        }
        foreach (['support_ticket_messages' => 'ticket_id', 'registration_customer_sources' => 'registration_profile_id'] as $child => $column) {
            $this->assertSame(0, DB::table($child)->where($column, $this->created[$child.'#parent'])->count(), "$child rows of the erased user must be gone");
        }

        // The other business keeps its data; the history now points at "Deleted user".
        $this->assertSame('active', DB::table('businesses')->where('id', $businessId)->value('status'));
        $this->assertSame('active', DB::table('users')->where('id', $owner->id)->value('status'));
        foreach (['leads', 'customers', 'whatsapp_messages', 'lead_remarks', 'orders', 'knowledge_sources'] as $table) {
            $this->assertTrue(DB::table($table)->where('id', $this->created[$table])->exists(), "$table of the other business must stay");
        }
        $this->assertSame($staff->id, (int) DB::table('lead_remarks')->where('id', $this->created['lead_remarks'])->value('user_id'));
        $this->assertNull(DB::table('leads')->where('id', $this->created['leads'])->value('assigned_to'));
    }

    // ---------------------------------------------------------------------------------------

    private function fillEveryBusinessTable(int $businessId, User $actor): void
    {
        $map = ErasureMap::business();
        $this->created['businesses'] = $businessId;
        // Master data that the seeders do not create.
        if (! DB::table('coupons')->exists()) {
            DB::table('coupons')->insert(['code' => 'COVERAGE10', 'discount_value' => 10, 'created_at' => now(), 'updated_at' => now()]);
        }
        // The map lists children first; rows must be created parents first.
        $pending = array_reverse(array_keys($map));
        $pending = array_values(array_diff($pending, ['businesses', 'account_deletion_requests']));
        $errors = [];
        for ($pass = 0; $pass < 6 && $pending; $pass++) {
            $errors = [];
            foreach ($pending as $index => $table) {
                try {
                    // PostgreSQL refuses every later query after a failed insert, so each try gets its own savepoint.
                    $this->created[$table] = DB::transaction(fn () => $this->insertRow($table, $map[$table], $businessId, $actor));
                    unset($pending[$index]);
                } catch (\Throwable $e) {
                    $errors[$table] = Str::limit($e->getMessage(), 200);
                }
            }
        }
        $this->assertSame([], $errors, 'Could not create a test row for: '.json_encode($errors));
    }

    private function insertRow(string $table, array $entry, int $businessId, User $actor): int|string
    {
        if ($table === 'whatsapp_webhook_events') {
            $instance = DB::table('whatsapp_accounts')->where('id', $this->created['whatsapp_accounts'] ?? 0)->value('waba_id');
            throw_unless($instance, \RuntimeException::class, 'needs whatsapp_accounts first');

            return DB::table($table)->insertGetId(['provider' => 'evolution', 'event_id' => Str::random(20), 'event_type' => 'messages.upsert', 'signature_valid' => true, 'payload' => json_encode(['instance' => $instance, 'data' => ['text' => 'hello']]), 'processing_status' => 'processed', 'attempts' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        if ($table === 'social_webhook_events') {
            $connection = DB::table('social_connections')->where('id', $this->created['social_connections'] ?? 0)->first(['provider', 'provider_user_id']);
            throw_unless($connection, \RuntimeException::class, 'needs social_connections first');

            return DB::table($table)->insertGetId(['provider' => $connection->provider, 'event_key' => hash('sha256', Str::random(20)), 'account_id' => $connection->provider_user_id, 'field' => 'messages', 'payload' => json_encode(['text' => 'hello']), 'status' => 'processed', 'received_at' => now()]);
        }
        if ($table === 'notifications') {
            $id = (string) Str::uuid();
            DB::table($table)->insert(['id' => $id, 'type' => 'lead', 'notifiable_type' => User::class, 'notifiable_id' => '999999', 'data' => json_encode(['business_id' => DB::table('businesses')->where('id', $businessId)->value('public_id')]), 'created_at' => now(), 'updated_at' => now()]);

            return $id;
        }

        $foreign = [];
        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            $foreign[$foreignKey['columns'][0]] = $foreignKey['foreign_table'];
        }
        $row = [];
        foreach (Schema::getColumns($table) as $column) {
            $name = $column['name'];
            if ($column['auto_increment']) {
                continue;
            }
            if (array_key_exists($name, self::OVERRIDES[$table] ?? [])) {
                $row[$name] = self::OVERRIDES[$table][$name];
            } elseif ($name === ($entry['column'] ?? 'business_id') && isset($entry['via'])) {
                throw_unless(isset($this->created[$entry['via']]), \RuntimeException::class, "needs {$entry['via']} first");
                $row[$name] = $this->created[$entry['via']];
            } elseif (($foreign[$name] ?? null) === 'users' || $this->looksLikeUserColumn($table, $name)) {
                $row[$name] = $actor->id;
            } elseif (isset($foreign[$name])) {
                $value = $this->created[$foreign[$name]] ?? null;
                if ($value === null && ! array_key_exists($foreign[$name], ErasureMap::business())) {
                    $value = DB::table($foreign[$name])->value('id'); // master data (plans, languages, AI models ...)
                }
                throw_if($value === null && ! $column['nullable'], \RuntimeException::class, "needs {$foreign[$name]} first");
                $row[$name] = $value;
            } elseif ($name === 'business_id') {
                $row[$name] = $businessId;
            } elseif ($name === 'public_id') {
                $row[$name] = (string) Str::ulid();
            } elseif (! $column['nullable'] && $column['default'] === null) {
                $row[$name] = $this->filler($column);
            }
        }
        if (! Schema::hasColumn($table, 'id')) {
            DB::table($table)->insert($row);

            return $row[$this->keyColumn($table)];
        }

        return DB::table($table)->insertGetId($row);
    }

    private function looksLikeUserColumn(string $table, string $column): bool
    {
        return $table.'.'.$column !== 'branch_user.business_user_id'
            && preg_match('/(^|_)user_id$|_by$|^assigned_(to|from)$|^reporting_manager_id$|^assigned_employee_id$/', $column) === 1;
    }

    private function filler(array $column): mixed
    {
        $type = strtolower($column['type_name']);
        $length = preg_match('/\((\d+)/', (string) $column['type'], $match) ? (int) $match[1] : 255;

        return match (true) {
            str_contains($type, 'json') => '{}',
            $type === 'uuid' => (string) Str::uuid(),
            str_contains($type, 'int'), str_contains($type, 'bool') => 1,
            str_contains($type, 'decimal'), str_contains($type, 'numeric'), str_contains($type, 'float'), str_contains($type, 'double') => 1,
            $type === 'date' => now()->toDateString(),
            $type === 'time' => '09:00:00',
            str_contains($type, 'time') => now()->toDateTimeString(),
            default => Str::lower(Str::random(max(1, min($length, 12)))),
        };
    }

    /** Extra rows that belong to the user personally (no business). */
    private function fillUserTables(User $user): void
    {
        $now = now();
        $stamp = ['created_at' => $now, 'updated_at' => $now];
        $user->createToken('phone');
        DB::table('api_refresh_tokens')->insert($stamp + ['user_id' => $user->id, 'token_hash' => hash('sha256', Str::random(20))]);
        DB::table('user_sessions')->insert($stamp + ['user_id' => $user->id, 'token_id' => Str::random(20)]);
        DB::table('user_devices')->insert($stamp + ['user_id' => $user->id, 'device_uuid' => (string) Str::uuid(), 'fcm_token' => 'fcm', 'platform' => 'android']);
        DB::table('user_oauth_identities')->insert($stamp + ['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'google-'.$user->id, 'email' => $user->email]);
        DB::table('otp_requests')->insert($stamp + ['public_id' => (string) Str::ulid(), 'user_id' => $user->id, 'channel' => 'email', 'destination' => $user->email, 'purpose' => 'login', 'otp_hash' => 'x']);
        DB::table('user_ui_preferences')->insert($stamp + ['user_id' => $user->id, 'layout_density' => 'comfortable', 'sidebar_mode' => 'expanded', 'theme' => 'light']);
        DB::table('notifications')->insert(['id' => (string) Str::uuid(), 'type' => 'x', 'notifiable_type' => User::class, 'notifiable_id' => (string) $user->id, 'data' => '{}', 'created_at' => $now, 'updated_at' => $now]);
        $profile = DB::table('registration_profiles')->insertGetId($stamp + ['user_id' => $user->id, 'onboarding_step' => 1]);
        DB::table('registration_customer_sources')->insert(['registration_profile_id' => $profile, 'customer_source_id' => DB::table('customer_sources')->value('id')]);
        $this->created['registration_customer_sources#parent'] = $profile;
        DB::table('referral_codes')->insert($stamp + ['code' => 'REF'.Str::upper(Str::random(6)), 'owner_user_id' => $user->id, 'reward_type' => 'credits', 'reward_value' => 10, 'used_count' => 0, 'status' => 'active']);
        // A support ticket the user opened without any business.
        $ticket = DB::table('support_tickets')->insertGetId($stamp + ['public_id' => (string) Str::ulid(), 'business_id' => null, 'user_id' => $user->id, 'ticket_number' => 'T-'.Str::random(6), 'subject' => 'Help', 'description' => 'Please help me']);
        DB::table('support_ticket_messages')->insert($stamp + ['ticket_id' => $ticket, 'sender_user_id' => $user->id, 'message' => 'Hello']);
        $this->created['support_ticket_messages#parent'] = $ticket;
    }

    private function keyColumn(string $table): string
    {
        return match ($table) {
            'lead_tag' => 'lead_id',
            'permission_role' => 'role_id',
            default => 'id',
        };
    }

    private function makeUser(string $name): User
    {
        return User::create([
            'public_id' => (string) Str::ulid(), 'name' => $name, 'email' => Str::lower((string) Str::ulid()).'@example.test',
            'mobile_country_code' => '+91', 'timezone' => 'Asia/Kolkata', 'platform_role' => 'user', 'status' => 'active',
        ]);
    }

    private function makeBusinessRow(User $owner): int
    {
        return (int) DB::table('businesses')->insertGetId([
            'public_id' => (string) Str::ulid(), 'owner_user_id' => $owner->id, 'category_id' => DB::table('business_categories')->value('id'),
            'name' => 'Coverage Co', 'slug' => 'coverage-'.Str::lower(Str::random(6)), 'default_language_id' => DB::table('languages')->value('id'),
            'timezone' => 'Asia/Kolkata', 'currency_code' => 'INR', 'date_format' => 'd-m-Y', 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function deletionRequest(User $user): void
    {
        DB::table('account_deletion_requests')->insert([
            'public_id' => (string) Str::ulid(), 'user_id' => $user->id, 'scope' => 'account', 'status' => 'scheduled',
            'requested_at' => now()->subDays(31), 'scheduled_deletion_at' => now()->subDay(),
            'created_at' => now()->subDays(31), 'updated_at' => now()->subDays(31),
        ]);
    }
}
