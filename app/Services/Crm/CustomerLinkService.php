<?php

namespace App\Services\Crm;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** One place that finds or creates the customer behind a lead or a WhatsApp contact. */
class CustomerLinkService
{
    /**
     * Links a lead, and the WhatsApp contact and chats of that lead, to one customer.
     * Returns null when the lead has no contact detail, or when only the email matches a customer with another mobile number.
     * Then the user decides on the lead page. A won lead always gets a customer, so $separate creates a new one.
     */
    public function linkLead(int $leadId, bool $separate = false): ?int
    {
        return DB::transaction(function () use ($leadId, $separate): ?int {
            $lead = DB::table('leads')->where('id', $leadId)->whereNull('deleted_at')->first();
            if (! $lead) {
                return null;
            }
            $customerId = $lead->customer_id ? (int) $lead->customer_id : $this->resolve((int) $lead->business_id, [
                'branch_id' => $lead->branch_id, 'first_name' => $lead->first_name, 'last_name' => $lead->last_name,
                'email' => $lead->email, 'country' => $lead->mobile_country_code, 'mobile' => $lead->mobile, 'source_id' => $lead->source_id,
                'score' => max((float) $lead->final_score, (float) $lead->ai_score),
                'metadata' => ['created_from' => 'lead', 'converted_from_lead_id' => $lead->public_id, 'company_name' => $lead->company_name],
            ], $separate || $lead->converted_at);
            if (! $customerId) {
                return null;
            }
            if (! $lead->customer_id) {
                DB::table('leads')->where('id', $leadId)->update(['customer_id' => $customerId]);
            }
            foreach (['whatsapp_contacts', 'whatsapp_conversations'] as $table) {
                DB::table($table)->where('business_id', $lead->business_id)->where('lead_id', $leadId)
                    ->where(fn ($q) => $q->whereNull('customer_id')->orWhere('customer_id', '!=', $customerId))
                    ->update(['customer_id' => $customerId, 'updated_at' => now()]);
            }

            return $customerId;
        });
    }

    /** The customer with the lead's email but another mobile number. The user has not confirmed yet that it is the same person. */
    public function possibleCustomer(object $lead): ?object
    {
        $customers = DB::table('customers')->where('business_id', $lead->business_id)->whereNull('deleted_at');
        if ($lead->customer_id) {
            $confirmed = (int) data_get(json_decode((string) ($lead->metadata ?? ''), true), 'confirmed_customer_id');
            $customer = $confirmed === (int) $lead->customer_id ? null : (clone $customers)->where('id', $lead->customer_id)->first();
        } else {
            $customer = $this->customerByEmail((int) $lead->business_id, $lead->email);
        }

        return $customer && $this->otherMobile($customer, $lead->mobile_country_code, $lead->mobile) ? $customer : null;
    }

    public function confirmCustomer(int $leadId, int $customerId): void
    {
        $metadata = json_decode((string) DB::table('leads')->where('id', $leadId)->value('metadata'), true) ?: [];
        DB::table('leads')->where('id', $leadId)->update([
            'customer_id' => $customerId, 'metadata' => json_encode(['confirmed_customer_id' => $customerId] + $metadata, JSON_UNESCAPED_UNICODE), 'updated_at' => now(),
        ]);
        $this->linkLead($leadId);
    }

    public function separateCustomer(int $leadId): void
    {
        DB::table('leads')->where('id', $leadId)->update(['customer_id' => null, 'updated_at' => now()]);
        $this->linkLead($leadId, true);
    }

    /**
     * A renamed lead renames the customer that was made from it, but only while that customer still has the lead's
     * old name. A name someone changed on the customer, or a customer that existed before the lead, is never changed.
     */
    public function followLeadName(int $leadId, object|array $before): void
    {
        $old = (array) $before;
        if (! array_key_exists('first_name', $old)) {
            return;
        }
        $lead = DB::table('leads')->where('id', $leadId)->whereNull('deleted_at')->first(['public_id', 'business_id', 'customer_id', 'first_name', 'last_name']);
        // The same rules as a new customer made from a lead (see resolve()).
        $name = fn ($first, $last) => [Str::limit(trim((string) $first) ?: 'Customer', 100, ''), filled($last) ? Str::limit(trim((string) $last), 100, '') : null];
        if (! $lead?->customer_id || ($was = $name($old['first_name'], $old['last_name'] ?? null)) === ($now = $name($lead->first_name, $lead->last_name))) {
            return;
        }
        $customer = DB::table('customers')->where('id', $lead->customer_id)->where('business_id', $lead->business_id)->whereNull('deleted_at')->first(['id', 'first_name', 'last_name', 'metadata']);
        if (! $customer || data_get(json_decode((string) $customer->metadata, true), 'converted_from_lead_id') !== $lead->public_id
            || [(string) $customer->first_name, filled($customer->last_name) ? (string) $customer->last_name : null] !== $was) {
            return;
        }
        DB::table('customers')->where('id', $customer->id)->update(['first_name' => $now[0], 'last_name' => $now[1], 'updated_at' => now()]);
        // Shows in the customer's history as "First name: old to new".
        DB::table('audit_logs')->insert(['business_id' => $lead->business_id, 'user_id' => auth()->id(), 'event' => 'customer.updated',
            'auditable_type' => 'customer', 'auditable_id' => (string) $customer->id,
            'old_values' => json_encode(['first_name' => $was[0], 'last_name' => $was[1]], JSON_UNESCAPED_UNICODE),
            'new_values' => json_encode(['first_name' => $now[0], 'last_name' => $now[1]], JSON_UNESCAPED_UNICODE),
            'url' => request()->fullUrl(), 'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 255, ''), 'created_at' => now()->toDateTimeString()]);
    }

    private function customerByEmail(int $businessId, ?string $email): ?object
    {
        $email = Str::lower(trim((string) $email));

        return $email === '' ? null : DB::table('customers')->where('business_id', $businessId)->whereNull('deleted_at')
            ->whereRaw('LOWER(email) = ?', [$email])->orderBy('id')->first();
    }

    private function otherMobile(object $customer, ?string $country, ?string $mobile): bool
    {
        [$leadCode, $leadNumber] = $this->phone($country, $mobile);
        [$code, $number] = $this->phone($customer->mobile_country_code, $customer->mobile);

        return $leadNumber && $number && ($leadNumber !== $number || ($leadCode && $code && $leadCode !== $code));
    }

    /** Every WhatsApp chat belongs to a customer, even before it becomes a lead. */
    public function linkContact(int $contactId): ?int
    {
        return DB::transaction(function () use ($contactId): ?int {
            $contact = DB::table('whatsapp_contacts')->where('id', $contactId)->first();
            if (! $contact) {
                return null;
            }
            $customerId = $contact->customer_id ? (int) $contact->customer_id : null;
            // A chat id that is not a phone number (for example a linked-device id) cannot identify a customer.
            if (! $customerId && $this->isPhone($contact)) {
                [$first, $last] = array_pad(preg_split('/\s+/', trim((string) $contact->profile_name) ?: 'WhatsApp customer', 2), 2, null);
                $customerId = $this->resolve((int) $contact->business_id, [
                    'branch_id' => null, 'first_name' => $first, 'last_name' => $last, 'email' => null,
                    'country' => null, 'mobile' => $contact->mobile, 'source_id' => null, 'score' => 0,
                    'metadata' => ['created_from' => 'whatsapp'],
                ]);
            }
            if (! $customerId) {
                return null;
            }
            DB::table('whatsapp_contacts')->where('id', $contactId)->whereNull('customer_id')->update(['customer_id' => $customerId]);
            DB::table('whatsapp_conversations')->where('whatsapp_contact_id', $contactId)->whereNull('customer_id')->update(['customer_id' => $customerId]);

            return $customerId;
        });
    }

    /** Saves the won deal as a completed service, so revenue and service history match the CRM. */
    public function recordWonDeal(object $lead, int $customerId, float $dealValue): void
    {
        $values = ['customer_id' => $customerId, 'amount_minor' => (int) round($dealValue * 100), 'completed_at' => now(), 'status' => 'completed', 'updated_at' => now()];
        $existing = DB::table('customer_services')->where('business_id', $lead->business_id)->where('lead_id', $lead->id);
        if ((clone $existing)->exists()) {
            $existing->update($values);

            return;
        }
        DB::table('customer_services')->insert($values + [
            'business_id' => $lead->business_id, 'branch_id' => $lead->branch_id, 'lead_id' => $lead->id,
            'service_name' => Str::limit($lead->requirement ?: $lead->company_name ?: 'Won deal', 190, ''),
            'currency' => $lead->currency ?: 'INR', 'started_at' => $lead->created_at, 'assigned_employee_id' => $lead->assigned_to,
            'metadata' => json_encode(['converted_from_lead_id' => $lead->public_id]), 'created_at' => now(),
        ]);
    }

    private function isPhone(object $contact): bool
    {
        $remote = (string) data_get(json_decode((string) ($contact->metadata ?? ''), true), 'remote_jid', '');
        if (str_contains($remote, '@lid') && (string) $contact->mobile === (string) $contact->wa_id) {
            return false;
        }

        return (bool) preg_match('/^[0-9]{7,15}$/', (string) $contact->mobile);
    }

    private function resolve(int $businessId, array $data, bool $separate = false): ?int
    {
        $email = Str::lower(trim((string) $data['email'])) ?: null;
        [$country, $mobile] = $this->phone($data['country'], $data['mobile']);
        if (! $email && ! $mobile) {
            return null;
        }
        // Two messages from a new number can arrive together; this stops two customers being created.
        DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first(['id']);
        $customer = null;
        if ($mobile) {
            $digits = preg_replace('/\D+/', '', (string) $country);
            $customer = DB::table('customers')->where('business_id', $businessId)->whereNull('deleted_at')
                ->where(fn ($q) => $q
                    ->where(fn ($same) => $same->where('mobile', $mobile)->where(fn ($c) => $c->where('mobile_country_code', $country)->orWhereNull('mobile_country_code')))
                    ->orWhere('mobile', $digits.$mobile))
                ->orderBy('id')->first();
        }
        if (! $customer && $email) {
            $customer = $this->customerByEmail($businessId, $email);
            // People share an email address (a family or an office), so it does not prove that two mobile numbers are one person.
            if ($customer && $this->otherMobile($customer, $country, $mobile)) {
                if (! $separate) {
                    return null;
                }
                // One business cannot have two customers with the same email. The lead keeps the address.
                [$customer, $email] = [null, null];
            }
        }
        if ($customer) {
            DB::table('customers')->where('id', $customer->id)->update(array_filter([
                'primary_branch_id' => $customer->primary_branch_id ? null : $data['branch_id'],
                'email' => $customer->email ? null : $email,
            ]) + ['last_interaction_at' => now(), 'updated_at' => now()]);

            return (int) $customer->id;
        }

        return (int) DB::table('customers')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'primary_branch_id' => $data['branch_id'],
            'first_name' => Str::limit(trim((string) $data['first_name']) ?: 'Customer', 100, ''),
            'last_name' => filled($data['last_name']) ? Str::limit(trim($data['last_name']), 100, '') : null,
            'email' => $email, 'mobile_country_code' => $mobile ? $country : null, 'mobile' => $mobile ?: '',
            'source_id' => $data['source_id'], 'lifecycle_status' => 'active', 'engagement_score' => $data['score'],
            // An enquiry is not a marketing opt-in. The business records consent on the customer profile.
            'whatsapp_opt_in' => false,
            'last_interaction_at' => now(), 'metadata' => json_encode($data['metadata'], JSON_UNESCAPED_UNICODE),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** WhatsApp numbers arrive as 919876543210; CRM forms save +91 and 9876543210. Both must match the same person. */
    private function phone(?string $country, ?string $mobile): array
    {
        $number = preg_replace('/\D+/', '', (string) $mobile);
        if (strlen($number) < 7) {
            return [$country, null];
        }
        $code = preg_replace('/\D+/', '', (string) $country);
        if ($code === '' && strlen($number) === 12 && str_starts_with($number, '91')) {
            $code = '91';
        }
        if ($code !== '' && str_starts_with($number, $code) && strlen($number) - strlen($code) >= 10) {
            $number = substr($number, strlen($code));
        }

        return [$code !== '' ? '+'.$code : null, substr($number, 0, 20)];
    }
}
