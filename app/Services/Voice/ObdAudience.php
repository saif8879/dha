<?php

namespace App\Services\Voice;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Who a campaign calls: numbers typed or imported, the business's customers, or its leads, filtered by
 * status and branch. Numbers are checked, de-duplicated and matched against the do-not-call list.
 */
class ObdAudience
{
    public const SOURCES = ['manual', 'customers', 'leads'];

    public const MAX_RECIPIENTS = 10000;

    public function __construct(private readonly ObdDoNotCall $doNotCall) {}

    /**
     * @param  array{source: string, numbers?: string, statuses?: array, lead_statuses?: array, branch_only?: bool}  $audience
     * @return array{recipients: list<array{phone: string, name: ?string, customer_id: ?int, lead_id: ?int}>, skipped: array{invalid: int, duplicate: int, do_not_call: int}, source: string}
     */
    public function resolve(int $businessId, ?int $branchId, array $audience): array
    {
        $source = in_array($audience['source'] ?? 'manual', self::SOURCES, true) ? $audience['source'] : 'manual';
        $skipped = ['invalid' => 0, 'duplicate' => 0, 'do_not_call' => 0];
        $recipients = [];
        $add = function (?string $raw, ?string $name = null, ?int $customerId = null, ?int $leadId = null) use (&$recipients, &$skipped): void {
            $phone = ObdReports::phone((string) $raw);
            if (! $phone) {
                $skipped['invalid']++;

                return;
            }
            if (isset($recipients[$phone])) {
                $skipped['duplicate']++;
                $recipients[$phone]['customer_id'] ??= $customerId;
                $recipients[$phone]['lead_id'] ??= $leadId;
                $recipients[$phone]['name'] ??= $name;

                return;
            }
            $recipients[$phone] = ['phone' => $phone, 'name' => $name ? mb_substr(trim($name), 0, 120) : null, 'customer_id' => $customerId, 'lead_id' => $leadId];
        };

        if ($source === 'manual') {
            foreach (preg_split('/[;\r\n]+/', trim((string) ($audience['numbers'] ?? ''))) as $line) {
                $line = trim($line);
                if ($line === '' || preg_match('/^(phone|mobile|number)s?$/i', $line)) {
                    continue;
                }
                // A line with letters is one person ("Name, 98765 43210" or "98765 43210 Name"): the name goes on the report.
                if (preg_match('/\p{L}/u', $line) && preg_match('/^(.*?)[\s,;]*(\+?\d[\d\s()-]{8,}\d)[\s,;]*(.*)$/u', $line, $m)) {
                    $add($m[2], trim($m[1].' '.$m[3]) ?: null);

                    continue;
                }
                // Otherwise the line may list several numbers separated by commas.
                foreach (preg_split('/,+/', $line) as $token) {
                    if (trim($token) !== '') {
                        $add(trim($token));
                    }
                }
            }
        } elseif ($source === 'customers') {
            $statuses = array_values(array_filter((array) ($audience['statuses'] ?? []), 'is_string'));
            DB::table('customers')->where('business_id', $businessId)->whereNull('deleted_at')
                ->when($branchId && ! empty($audience['branch_only']), fn ($q) => $q->where('primary_branch_id', $branchId))
                ->when($statuses, fn ($q) => $q->whereIn('lifecycle_status', $statuses))
                ->orderBy('id')->select(['id', 'first_name', 'last_name', 'mobile'])->limit(self::MAX_RECIPIENTS * 2)
                ->get()->each(fn ($row) => $add($row->mobile, trim($row->first_name.' '.$row->last_name), (int) $row->id));
        } else {
            $codes = array_values(array_filter((array) ($audience['lead_statuses'] ?? []), 'is_string'));
            DB::table('leads')->where('leads.business_id', $businessId)->whereNull('leads.deleted_at')->whereNotNull('leads.mobile')
                ->when($branchId && ! empty($audience['branch_only']), fn ($q) => $q->where('leads.branch_id', $branchId))
                ->when($codes, fn ($q) => $q->join('lead_statuses', 'lead_statuses.id', '=', 'leads.status_id')->whereIn('lead_statuses.code', $codes))
                ->orderBy('leads.id')->select(['leads.id', 'leads.first_name', 'leads.last_name', 'leads.mobile', 'leads.customer_id'])->limit(self::MAX_RECIPIENTS * 2)
                ->get()->each(fn ($row) => $add($row->mobile, trim($row->first_name.' '.$row->last_name), $row->customer_id ? (int) $row->customer_id : null, (int) $row->id));
        }

        if ($recipients) {
            $blocked = $this->doNotCall->blocked($businessId, array_keys($recipients));
            foreach ($blocked as $phone => $_) {
                unset($recipients[$phone]);
                $skipped['do_not_call']++;
            }
        }
        if (count($recipients) > self::MAX_RECIPIENTS) {
            throw ValidationException::withMessages(['audience' => ['A campaign can call at most '.number_format(self::MAX_RECIPIENTS).' numbers at once. Narrow the audience or split it.']]);
        }

        return ['recipients' => array_values($recipients), 'skipped' => $skipped, 'source' => $source];
    }

    /** Counts and a few example names, for the audience step of the campaign wizard. */
    public function preview(int $businessId, ?int $branchId, array $audience): array
    {
        $result = $this->resolve($businessId, $branchId, $audience);
        $sample = collect($result['recipients'])->take(6)->map(fn ($r) => ['name' => $r['name'], 'phone' => substr($r['phone'], 0, 2).'XXXX'.substr($r['phone'], -4)])->all();

        return ['count' => count($result['recipients']), 'skipped' => $result['skipped'], 'sample' => $sample, 'source' => $result['source']];
    }
}
