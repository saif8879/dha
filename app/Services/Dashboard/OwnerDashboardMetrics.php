<?php

namespace App\Services\Dashboard;

use App\Support\IndiaTime;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Every number on the owner's CRM dashboard, read from saved records of one business (and branch, when chosen). */
class OwnerDashboardMetrics
{
    private int $businessId;

    private ?int $branchId;

    private string $from;

    private string $until;

    private string $previousFrom;

    public function for(int $businessId, ?int $branchId, DashboardPeriod $period): array
    {
        $this->businessId = $businessId;
        $this->branchId = $branchId;
        $this->from = DashboardPeriod::stored($period->from);
        $this->until = DashboardPeriod::stored($period->until);
        $this->previousFrom = DashboardPeriod::stored($period->previousFrom());
        $buckets = $period->buckets();

        return [
            'period' => $period->toArray(),
            'updated_at' => IndiaTime::show(now(), format: 'd M, h:i A'),
            'kpis' => $this->kpis(),
            'customers' => $this->customers($buckets),
            'assignment' => $this->assignment(),
            'conversion' => $this->conversion(),
            'sales' => $this->sales($buckets),
            'conversations' => $this->conversations(),
        ];
    }

    /**
     * Totals (customers, pipeline, hot) are compared with the same total when the range began.
     * Won leads and revenue are counted inside the range and compared with the range before it.
     */
    private function kpis(): array
    {
        // Hot = the Hot stage or marked hot by the AI, counted once (the same rule as the Leads page).
        $hot = fn () => $this->leads()->where(fn ($query) => $query->where('leads.ai_temperature', 'hot')
            ->orWhereIn('leads.status_id', DB::table('lead_statuses')->where('code', 'hot')->select('id')));
        $now = now(IndiaTime::ZONE);
        $today = $now->copy()->startOfDay();
        $aiReplies = fn ($from, $until) => $this->messages()->where('messages.direction', 'outbound')->whereNotNull('messages.ai_generation_id')
            ->where('messages.created_at', '>=', DashboardPeriod::stored($from))->where('messages.created_at', '<=', DashboardPeriod::stored($until))->count();

        return [
            'customers' => $this->compare($this->existing($this->customerQuery(), 'created_at', $this->until)->count(), $this->existing($this->customerQuery(), 'created_at', $this->from)->count()),
            'pipeline' => $this->compare($this->openLeadsAt($this->until)->count(), $this->openLeadsAt($this->from)->count()),
            'hot' => $this->compare($this->existing($hot(), 'leads.created_at', $this->until)->count(), $this->existing($hot(), 'leads.created_at', $this->from)->count()),
            'won' => $this->compare($this->won($this->from, $this->until), $this->won($this->previousFrom, $this->from)),
            'ai_replies' => $this->compare($aiReplies($today, $now), $aiReplies($today->copy()->subDay(), $now->copy()->subDay())),
            'revenue_minor' => $this->compare($this->revenue($this->from, $this->until), $this->revenue($this->previousFrom, $this->from)),
        ];
    }

    private function customers(array $buckets): array
    {
        $running = $this->existing($this->customerQuery(), 'created_at', $this->from)->count();
        $points = [];
        foreach ($this->perBucket($this->customerQuery(), 'created_at', $buckets) as $index => $new) {
            $running += $new;
            $points[] = ['label' => $buckets[$index]['label'], 'title' => $buckets[$index]['title'], 'value' => $running, 'new' => $new];
        }

        return [
            'total' => $running,
            'chats' => $this->activeConversations()->count(),
            'wallet_credits' => (int) DB::table('credit_wallets')->where('business_id', $this->businessId)->value('balance'),
            'trend' => $points,
        ];
    }

    private function assignment(): array
    {
        $received = $this->received();
        $total = (clone $received)->count();
        $assigned = (clone $received)->whereNotNull('leads.assigned_to')->count();

        return ['total' => $total, 'assigned' => $assigned, 'unassigned' => $total - $assigned, 'rate' => $this->percent($assigned, $total)];
    }

    /** Of the leads received in the range, how many have been won so far. */
    private function conversion(): array
    {
        $wonOf = fn (string $from, string $until) => $this->received($from, $until)->where(fn ($query) => $query->whereNotNull('leads.converted_at')
            ->orWhereExists(fn ($status) => $status->selectRaw('1')->from('lead_statuses as won_statuses')->whereColumn('won_statuses.id', 'leads.status_id')->where('won_statuses.category', 'won')))->count();
        $total = $this->received()->count();
        $won = $wonOf($this->from, $this->until);
        $previous = $this->percent($wonOf($this->previousFrom, $this->from), $this->received($this->previousFrom, $this->from)->count());
        $rate = $this->percent($won, $total);

        return [
            'rate' => $rate, 'won' => $won, 'total' => $total, 'change' => $this->compare($rate, $previous)['change'],
            'open_conversations' => $this->conversationQuery()->whereNotIn('conversations.status', ['resolved', 'closed'])->count(),
        ];
    }

    private function sales(array $buckets): array
    {
        $leads = $this->perBucket($this->leads(), 'leads.created_at', $buckets);
        $won = $this->perBucket($this->leads(), 'leads.converted_at', $buckets);

        return [
            'trend' => array_map(fn ($bucket, $new, $closed) => ['label' => $bucket['label'], 'title' => $bucket['title'], 'leads' => $new, 'won' => $closed], $buckets, $leads, $won),
            'leads' => $this->compare($this->received()->count(), $this->received($this->previousFrom, $this->from)->count()),
            'won' => $this->compare($this->won($this->from, $this->until), $this->won($this->previousFrom, $this->from)),
        ];
    }

    private function conversations(): array
    {
        $channel = ConversationChannel::origin();
        $found = ConversationChannel::join($this->activeConversations())->selectRaw("$channel as channel, COUNT(*) as total")->groupByRaw($channel)->pluck('total', 'channel');
        // Instagram Direct chats with a message in this period, grouped the same way (by where the customer came from).
        if (DB::getSchemaBuilder()->hasTable('social_conversations')) {
            $instagram = ConversationChannel::join(DB::table('social_conversations as conversations')->where('conversations.business_id', $this->businessId)->where('conversations.provider', 'instagram')
                ->whereExists(fn ($query) => $query->selectRaw('1')->from('social_messages as activity')->whereColumn('activity.conversation_id', 'conversations.id')
                    ->where('activity.created_at', '>=', $this->from)->where('activity.created_at', '<', $this->until)))
                ->selectRaw("$channel as channel, COUNT(*) as total")->groupByRaw($channel)->pluck('total', 'channel');
            foreach ($instagram as $key => $total) {
                // A customer who wrote on Instagram without any other source came from Instagram.
                $key = $key === 'whatsapp' ? 'instagram' : $key;
                $found[$key] = (int) ($found[$key] ?? 0) + (int) $total;
            }
        }
        $channels = [];
        foreach (ConversationChannel::LABELS as $key => $label) {
            $channels[] = ['key' => $key, 'label' => $label, 'total' => (int) ($found[$key] ?? 0)];
        }
        $generations = DB::table('ai_generations')->where('business_id', $this->businessId)->where('generation_type', 'whatsapp_reply')
            ->when($this->branchId, fn ($query) => $query->where(fn ($scope) => $scope->whereNull('branch_id')->orWhere('branch_id', $this->branchId)))
            ->where('created_at', '>=', $this->from)->where('created_at', '<', $this->until)
            ->whereIn('status', ['completed', 'failed'])->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $finished = (int) $generations->sum();

        return [
            'total' => array_sum(array_column($channels, 'total')),
            'channels' => $channels,
            'first_reply_seconds' => $this->averageFirstReply(),
            'ai_success_rate' => $finished ? $this->percent((int) ($generations['completed'] ?? 0), $finished) : null,
        ];
    }

    /** Average wait between a customer's first message in the range and the first reply after it. Unanswered chats are left out. */
    private function averageFirstReply(): ?float
    {
        $first = $this->messages()->where('messages.direction', 'inbound')->where('messages.created_at', '>=', $this->from)->where('messages.created_at', '<', $this->until)
            ->selectRaw('messages.conversation_id, MIN(messages.id) as first_id, MIN(messages.created_at) as asked_at')->groupBy('messages.conversation_id');
        $total = 0;
        $count = 0;
        $pairs = DB::table('whatsapp_messages as replies')->joinSub($first, 'questions', 'questions.conversation_id', '=', 'replies.conversation_id')
            ->where('replies.direction', 'outbound')->whereColumn('replies.id', '>', 'questions.first_id')
            ->selectRaw('questions.conversation_id, questions.asked_at, MIN(replies.created_at) as answered_at')->groupBy('questions.conversation_id', 'questions.asked_at');
        foreach ($pairs->cursor() as $pair) {
            $total += max(0, strtotime((string) $pair->answered_at) - strtotime((string) $pair->asked_at));
            $count++;
        }

        return $count ? round($total / $count, 1) : null;
    }

    private function leads(): Builder
    {
        return DB::table('leads')->where('leads.business_id', $this->businessId)->whereNull('leads.deleted_at')
            ->when($this->branchId, fn ($query) => $query->where('leads.branch_id', $this->branchId));
    }

    private function received(?string $from = null, ?string $until = null): Builder
    {
        return $this->leads()->where('leads.created_at', '>=', $from ?? $this->from)->where('leads.created_at', '<', $until ?? $this->until);
    }

    private function won(string $from, string $until): int
    {
        return $this->leads()->where('leads.converted_at', '>=', $from)->where('leads.converted_at', '<', $until)->count();
    }

    /** Leads that were still being worked on at a moment. Won, lost and rejected leads have left the pipeline. */
    private function openLeadsAt(string $moment): Builder
    {
        return $this->existing($this->leads(), 'leads.created_at', $moment)
            ->where(fn ($query) => $query->whereNull('leads.converted_at')->orWhere('leads.converted_at', '>=', $moment))
            ->where(fn ($query) => $query->whereNull('leads.lost_at')->orWhere('leads.lost_at', '>=', $moment))
            ->where(fn ($query) => $query->where('leads.converted_at', '>=', $moment)->orWhere('leads.lost_at', '>=', $moment)
                ->orWhereNotExists(fn ($status) => $status->selectRaw('1')->from('lead_statuses as closed')->whereColumn('closed.id', 'leads.status_id')->whereIn('closed.category', ['won', 'lost'])));
    }

    private function customerQuery(): Builder
    {
        return DB::table('customers')->where('business_id', $this->businessId)->whereNull('deleted_at')
            ->when($this->branchId, fn ($query) => $query->where('primary_branch_id', $this->branchId));
    }

    private function conversationQuery(): Builder
    {
        return DB::table('whatsapp_conversations as conversations')->where('conversations.business_id', $this->businessId)
            ->when($this->branchId, fn ($query) => $query->where(fn ($scope) => $scope->whereNull('conversations.branch_id')->orWhere('conversations.branch_id', $this->branchId)));
    }

    private function activeConversations(): Builder
    {
        return $this->conversationQuery()->whereExists(fn ($query) => $query->selectRaw('1')->from('whatsapp_messages as activity')
            ->whereColumn('activity.conversation_id', 'conversations.id')->where('activity.created_at', '>=', $this->from)->where('activity.created_at', '<', $this->until));
    }

    private function messages(): Builder
    {
        return DB::table('whatsapp_messages as messages')->join('whatsapp_conversations as conversations', 'conversations.id', '=', 'messages.conversation_id')
            ->where('messages.business_id', $this->businessId)
            ->when($this->branchId, fn ($query) => $query->where(fn ($scope) => $scope->whereNull('conversations.branch_id')->orWhere('conversations.branch_id', $this->branchId)));
    }

    private function revenue(string $from, string $until): int
    {
        $date = 'COALESCE(completed_at, updated_at, created_at)';

        return (int) DB::table('customer_services')->where('business_id', $this->businessId)
            ->when($this->branchId, fn ($query) => $query->where(fn ($scope) => $scope->whereNull('branch_id')->orWhere('branch_id', $this->branchId)))
            ->where(fn ($query) => $query->whereNotNull('completed_at')->orWhere('status', 'completed'))
            ->whereRaw("$date >= ?", [$from])->whereRaw("$date < ?", [$until])->sum('amount_minor');
    }

    /** Records saved before a moment. Old rows without a date count as always there. */
    private function existing(Builder $query, string $column, string $moment): Builder
    {
        return $query->where(fn ($scope) => $scope->where($column, '<', $moment)->orWhereNull($column));
    }

    /** Counts all chart steps in one query. */
    private function perBucket(Builder $query, string $column, array $buckets): array
    {
        $bindings = [];
        $columns = [];
        foreach ($buckets as $index => $bucket) {
            $columns[] = "SUM(CASE WHEN $column >= ? AND $column < ? THEN 1 ELSE 0 END) as bucket_$index";
            array_push($bindings, $bucket['from'], $bucket['until']);
        }
        $row = $query->where($column, '>=', $buckets[0]['from'])->where($column, '<', end($buckets)['until'])->selectRaw(implode(', ', $columns), $bindings)->first();

        return array_map(fn ($index) => (int) ($row->{"bucket_$index"} ?? 0), array_keys($buckets));
    }

    private function percent(int $part, int $whole): float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : 0.0;
    }

    /** "change" is null when there was nothing to compare with, so the page never invents a percentage. */
    private function compare(int|float $value, int|float $previous): array
    {
        return ['value' => $value, 'previous' => $previous, 'change' => $previous > 0 ? round(($value - $previous) / $previous * 100, 1) : null];
    }
}
