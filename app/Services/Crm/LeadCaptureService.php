<?php

namespace App\Services\Crm;

use App\Rules\MobileNumber;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Lead capture: one secret web address per business that other sites send new enquiries to
 * (the business's own website form, Google Ads lead forms, IndiaMART and Justdial).
 *
 * The address ends in a key: the connection's public id followed by a random secret. The secret is
 * kept encrypted, so the owner can see the address again, and its hash is what a request is checked
 * against. A new link replaces the secret and the old addresses stop working at once.
 */
class LeadCaptureService
{
    public const PROVIDER = 'lead_capture';

    /** Address part => [lead source code, name people see]. The codes are built-in sources of LeadCatalog::SOURCES. */
    public const SOURCES = [
        'website' => ['website_form', 'Website form'],
        'google-ads' => ['google_ads', 'Google Ads'],
        'indiamart' => ['indiamart', 'IndiaMART'],
        'justdial' => ['justdial', 'Justdial'],
    ];

    private const SECRET_LENGTH = 40;

    /** Calling codes with two digits. 1 and 7 have one digit; every other code has three. */
    private const TWO_DIGIT_CODES = [20, 27, 30, 31, 32, 33, 34, 36, 39, 40, 41, 43, 44, 45, 46, 47, 48, 49, 51, 52, 53, 54, 55, 56, 57, 58,
        60, 61, 62, 63, 64, 65, 66, 81, 82, 84, 86, 90, 91, 92, 93, 94, 95, 98];

    public function __construct(private readonly LeadDuplicateService $duplicates) {}

    public function endpoint(int $businessId): ?object
    {
        return DB::table('integration_connections')->where('business_id', $businessId)->where('provider', self::PROVIDER)->first();
    }

    /** Turns lead capture on for the business. Pressing it again keeps the address it already has. */
    public function enable(int $businessId, int $userId): object
    {
        return DB::transaction(function () use ($businessId, $userId) {
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first(['id']);
            if ($existing = $this->endpoint($businessId)) {
                return $existing;
            }
            $secret = Str::random(self::SECRET_LENGTH);
            DB::table('integration_connections')->insert([
                'public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'branch_id' => null, 'provider' => self::PROVIDER,
                'connection_name' => 'Website, Google Ads, IndiaMART and Justdial', 'credentials_encrypted' => Crypt::encryptString($secret),
                'status' => 'connected', 'connected_by' => $userId, 'connected_at' => now(),
                'settings' => json_encode(['secret_hash' => hash('sha256', $secret)]), 'created_at' => now(), 'updated_at' => now(),
            ]);

            return $this->endpoint($businessId);
        });
    }

    /** A new secret: every address given out before stops working. */
    public function regenerate(int $businessId, int $userId): ?object
    {
        $endpoint = $this->endpoint($businessId);
        if (! $endpoint) {
            return null;
        }
        $secret = Str::random(self::SECRET_LENGTH);
        $settings = (array) json_decode((string) $endpoint->settings, true);
        DB::table('integration_connections')->where('id', $endpoint->id)->update([
            'credentials_encrypted' => Crypt::encryptString($secret), 'connected_by' => $userId,
            'settings' => json_encode(['secret_hash' => hash('sha256', $secret)] + $settings), 'updated_at' => now(),
        ]);

        return $this->endpoint($businessId);
    }

    public function disable(int $businessId): void
    {
        DB::table('integration_connections')->where('business_id', $businessId)->where('provider', self::PROVIDER)->delete();
    }

    public function secret(object $endpoint): string
    {
        return Crypt::decryptString($endpoint->credentials_encrypted);
    }

    /** @return array<string, string> address part => full web address */
    public function urls(object $endpoint): array
    {
        $token = $endpoint->public_id.$this->secret($endpoint);

        return collect(self::SOURCES)->mapWithKeys(fn ($source, $key) => [$key => route('lead-capture.receive', ['token' => $token, 'source' => $key])])->all();
    }

    /** A ready enquiry form for the business's own website. It posts to the website address and thanks the visitor. */
    public function websiteSnippet(string $url): string
    {
        $form = <<<'HTML'
<form id="dhanode-enquiry" action="__URL__" method="post">
  <input name="name" placeholder="Your name" required>
  <input name="mobile" placeholder="Mobile number" required>
  <input name="email" type="email" placeholder="Email (optional)">
  <textarea name="message" placeholder="How can we help you?"></textarea>
  <input name="_gotcha" style="display:none" tabindex="-1" autocomplete="off">
  <button type="submit">Send enquiry</button>
  <p id="dhanode-enquiry-done" hidden>Thank you! We will contact you soon.</p>
</form>
<script>
document.getElementById('dhanode-enquiry').addEventListener('submit', function (event) {
  event.preventDefault();
  var form = event.target;
  fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } })
    .then(function (response) {
      if (!response.ok) { throw new Error('not sent'); }
      form.reset();
      document.getElementById('dhanode-enquiry-done').hidden = false;
    })
    .catch(function () { alert('Sorry, your enquiry could not be sent. Please check your mobile number and try again.'); });
});
</script>
HTML;

        return str_replace('__URL__', e($url), $form);
    }

    /** The connection a key belongs to, or null for a key that is wrong, switched off or of a closed business. */
    public function resolve(string $token): ?object
    {
        if (! preg_match('/^([0-9A-Z]{26})([A-Za-z0-9]{'.self::SECRET_LENGTH.'})$/D', $token, $parts)) {
            return null;
        }
        $endpoint = DB::table('integration_connections')->where('provider', self::PROVIDER)->where('public_id', $parts[1])->where('status', 'connected')->first();
        $hash = $endpoint ? (string) data_get(json_decode((string) $endpoint->settings, true), 'secret_hash', '') : '';
        if ($hash === '' || ! hash_equals($hash, hash('sha256', $parts[2]))) {
            return null;
        }
        $open = DB::table('businesses')->where('id', $endpoint->business_id)->whereNull('deleted_at')->where('status', 'active')->exists();

        return $open ? $endpoint : null;
    }

    /**
     * Reads what one source sent and saves each enquiry as a lead.
     *
     * @return list<array{lead: object, created: bool}>
     */
    public function receive(object $endpoint, string $sourceKey, array $input): array
    {
        [$code, $label] = self::SOURCES[$sourceKey] ?? throw new HttpException(404, 'Unknown lead source.');

        return array_map(fn (array $person) => $this->save($endpoint, $code, $label, $person), $this->people($endpoint, $sourceKey, $input));
    }

    /** @return list<array<string, mixed>> the enquiries in one request, in one shape for every source */
    private function people(object $endpoint, string $sourceKey, array $input): array
    {
        $text = fn ($value) => is_scalar($value) ? trim(strip_tags(str_ireplace(['<br>', '<br/>', '<br />'], "\n", (string) $value))) : '';

        switch ($sourceKey) {
            case 'google-ads':
                $this->check($input, ['google_key' => ['required', 'string', 'max:200'], 'user_column_data' => ['required', 'array', 'max:100']],
                    ['google_key.required' => 'The key is missing.', 'user_column_data.required' => 'No form answers were sent.']);
                // The key typed into Google Ads must be this business's secret.
                if (! hash_equals($this->secret($endpoint), (string) $input['google_key'])) {
                    throw new HttpException(403, 'The key does not match. Copy the key again from Dhanode.');
                }
                $columns = collect($input['user_column_data'])->filter(fn ($column) => is_array($column));
                $answers = $columns->mapWithKeys(fn ($column) => [Str::upper(str_replace(' ', '_', trim((string) ($column['column_id'] ?? $column['column_name'] ?? '')))) => $text($column['string_value'] ?? '')]);
                $known = ['FULL_NAME', 'FIRST_NAME', 'LAST_NAME', 'PHONE_NUMBER', 'EMAIL', 'COMPANY_NAME', 'CITY'];
                // Other answers go into the requirement as "Question: answer", with the question as the business wrote it.
                $others = $columns->reject(fn ($column) => in_array(Str::upper(str_replace(' ', '_', trim((string) ($column['column_id'] ?? '')))), $known, true))
                    ->map(fn ($column) => [$text($column['column_name'] ?? '') ?: Str::headline(Str::lower((string) ($column['column_id'] ?? ''))), $text($column['string_value'] ?? '')])
                    ->filter(fn ($pair) => $pair[0] !== '' && $pair[1] !== '');

                return [[
                    'name' => $answers->get('FULL_NAME') ?: trim($answers->get('FIRST_NAME', '').' '.$answers->get('LAST_NAME', '')),
                    'mobile' => $answers->get('PHONE_NUMBER'), 'email' => $answers->get('EMAIL'),
                    'company' => $answers->get('COMPANY_NAME'), 'location' => $answers->get('CITY'),
                    'message' => $others->map(fn ($pair) => $pair[0].': '.$pair[1])->implode("\n"),
                    'external_id' => $text($input['lead_id'] ?? ''),
                    'extra' => array_filter(['form_id' => $text($input['form_id'] ?? ''), 'campaign_id' => $text($input['campaign_id'] ?? '')]),
                    'test' => filter_var($input['is_test'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ]];

            case 'indiamart':
                $this->check($input, ['RESPONSE' => ['required', 'array']], ['RESPONSE.required' => 'No enquiry was sent.']);
                // The Push API sends one enquiry; a list is read too.
                $rows = array_is_list($input['RESPONSE']) ? array_slice($input['RESPONSE'], 0, 50) : [$input['RESPONSE']];

                return array_map(fn ($row) => [
                    'name' => $text($row['SENDER_NAME'] ?? ''),
                    'mobile' => $text($row['SENDER_MOBILE'] ?? '') ?: $text($row['SENDER_PHONE'] ?? '') ?: $text($row['SENDER_MOBILE_ALT'] ?? ''),
                    'email' => $text($row['SENDER_EMAIL'] ?? '') ?: $text($row['SENDER_EMAIL_ALT'] ?? ''),
                    'company' => $text($row['SENDER_COMPANY'] ?? ''),
                    'location' => implode(', ', array_filter([$text($row['SENDER_CITY'] ?? ''), $text($row['SENDER_STATE'] ?? '')])),
                    'message' => $text($row['QUERY_MESSAGE'] ?? '') ?: $text($row['SUBJECT'] ?? ''),
                    'external_id' => $text($row['UNIQUE_QUERY_ID'] ?? ''),
                    'extra' => array_filter(['product' => $text($row['QUERY_PRODUCT_NAME'] ?? ''), 'subject' => $text($row['SUBJECT'] ?? ''), 'category' => $text($row['QUERY_MCAT_NAME'] ?? '')]),
                ], array_values(array_filter($rows, 'is_array')));

            case 'justdial':
                $category = $text($input['category'] ?? '');
                $area = $text($input['area'] ?? '') ?: $text($input['brancharea'] ?? '');

                return [[
                    'name' => $text($input['name'] ?? ''), 'mobile' => $text($input['mobile'] ?? '') ?: $text($input['phone'] ?? ''),
                    'email' => $text($input['email'] ?? ''), 'company' => $text($input['company'] ?? ''),
                    'location' => implode(', ', array_filter([$area, $text($input['city'] ?? '')])),
                    'message' => $text($input['message'] ?? '') ?: ($category !== '' ? 'Looking for '.$category.($area !== '' ? ' in '.$area : '') : ''),
                    'external_id' => $text($input['leadid'] ?? ''),
                    'extra' => array_filter(['category' => $category]),
                ]];

            default: // website
                // The ready-made form has a hidden box people never fill in. When it is filled, a robot sent the form.
                if (filled($input['_gotcha'] ?? null)) {
                    return [];
                }

                return [[
                    'name' => $text($input['name'] ?? ''), 'mobile' => $text($input['mobile'] ?? '') ?: $text($input['phone'] ?? ''),
                    'email' => $text($input['email'] ?? ''), 'company' => $text($input['company'] ?? ''), 'location' => $text($input['city'] ?? ''),
                    'message' => $text($input['message'] ?? ''), 'external_id' => '', 'extra' => [],
                ]];
        }
    }

    /** @return array{lead: object, created: bool} */
    private function save(object $endpoint, string $code, string $label, array $person): array
    {
        $businessId = (int) $endpoint->business_id;
        $phone = filled($person['mobile']) ? self::mobile($person['mobile']) : null;
        $values = ['name' => $person['name'], 'mobile' => $person['mobile'], 'email' => Str::lower((string) $person['email']), 'message' => $person['message'],
            'company' => $person['company'], 'location' => $person['location'], 'external_id' => $person['external_id']];
        $this->check($values, [
            'name' => ['nullable', 'string', 'max:190'], 'mobile' => ['nullable', 'required_without:email', 'string', 'max:30'],
            'email' => ['nullable', 'required_without:mobile', 'email', 'max:190'], 'message' => ['nullable', 'string', 'max:5000'],
            'company' => ['nullable', 'string', 'max:190'], 'location' => ['nullable', 'string', 'max:255'], 'external_id' => ['nullable', 'string', 'max:150'],
        ], [
            'mobile.required_without' => 'Send a mobile number or an email address.', 'email.required_without' => 'Send a mobile number or an email address.',
            'email.email' => 'The email address is not valid.', 'name.max' => 'The name is too long.', 'message.max' => 'The message is too long.',
        ]);
        if (filled($person['mobile']) && ! $phone) {
            throw ValidationException::withMessages(['mobile' => 'The mobile number is not valid.']);
        }
        [$country, $mobile] = $phone ?? [null, null];
        $email = filled($values['email']) ? $values['email'] : null;

        $result = DB::transaction(function () use ($endpoint, $businessId, $code, $label, $person, $country, $mobile, $email) {
            // One at a time per business, so a source that sends the same enquiry twice gets one lead.
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first(['id']);
            if (filled($person['external_id'])) {
                $existing = DB::table('leads')->where('business_id', $businessId)->where('external_source', $code)->where('external_lead_id', $person['external_id'])->first();
                if ($existing) {
                    return ['lead' => $existing, 'created' => false];
                }
            }
            $duplicates = $this->duplicates->candidates($businessId, $email, $country, $mobile);
            [$pipelineId, $stageId, $statusId] = $this->pipelineDefaults($businessId);
            $name = Str::limit(preg_replace('/\s+/u', ' ', (string) $person['name']), 190, '');
            [$first, $last] = $name !== '' ? array_pad(explode(' ', $name, 2), 2, null) : [$label.' enquiry', null];
            $id = DB::table('leads')->insertGetId([
                'public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'branch_id' => null, 'pipeline_id' => $pipelineId, 'stage_id' => $stageId,
                'status_id' => $statusId, 'source_id' => LeadCatalog::sourceId($code), 'assigned_to' => null, 'created_by' => null,
                'external_source' => $code, 'external_lead_id' => filled($person['external_id']) ? $person['external_id'] : null,
                'first_name' => Str::limit($first, 100, ''), 'last_name' => $last ? Str::limit($last, 100, '') : null, 'email' => $email,
                'mobile_country_code' => $country, 'mobile' => $mobile, 'company_name' => $person['company'] ?: null,
                'requirement' => $person['message'] ?: 'Enquiry from '.$label.'.', 'location_text' => $person['location'] ?: null,
                'currency' => 'INR', 'priority' => 'NORMAL', 'ai_score' => 0, 'final_score' => 0,
                'metadata' => json_encode(array_filter(['origin' => 'lead_capture', 'source' => $code, 'test' => ! empty($person['test']) ?: null,
                    'possible_duplicate_ids' => collect($duplicates)->pluck('id')->all(), 'details' => $person['extra'] ?: null], fn ($value) => $value !== null), JSON_UNESCAPED_UNICODE),
                'last_activity_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('lead_activities')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'branch_id' => null, 'lead_id' => $id,
                'actor_user_id' => null, 'activity_type' => 'lead_created', 'subject' => 'Lead received from '.$label,
                'description' => ! empty($person['test']) ? 'Test lead sent by '.$label.'.' : 'Sent to Dhanode by '.$label.'.',
                'activity_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('integration_connections')->where('id', $endpoint->id)->update(['last_synced_at' => now(), 'updated_at' => now()]);

            return ['lead' => DB::table('leads')->where('id', $id)->first(), 'created' => true];
        });

        if ($result['created']) {
            // The same step as a lead added in the CRM: alerts for the team, and the customer record is made or linked.
            try {
                app(LeadNotificationService::class)->changed((int) $result['lead']->id);
            } catch (\Throwable $error) {
                report($error); // The lead is saved; a failed alert must not make the other site send it again.
            }
        }

        return $result;
    }

    /**
     * [country code, number] for a mobile number written in any usual way, or null when it is not one.
     * A number without a country code is an Indian number.
     *
     * @return array{0: string, 1: string}|null
     */
    public static function mobile(string $raw): ?array
    {
        $raw = trim($raw);
        if (! preg_match('/^\+?[0-9 ().\-]{7,30}$/D', $raw)) {
            return null;
        }
        $digits = (string) preg_replace('/\D+/', '', $raw);
        $international = str_starts_with($raw, '+') || str_starts_with($digits, '00');
        if (! $international) {
            $digits = ltrim($digits, '0');
            if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
                $digits = substr($digits, 2);
            }

            return MobileNumber::valid('+91', $digits) ? ['+91', $digits] : null;
        }
        $digits = ltrim($digits, '0');
        $length = in_array($digits[0] ?? '', ['1', '7'], true) ? 1 : (in_array((int) substr($digits, 0, 2), self::TWO_DIGIT_CODES, true) ? 2 : 3);
        $country = '+'.substr($digits, 0, $length);
        $number = substr($digits, $length);

        return $number !== '' && MobileNumber::valid($country, $number) ? [$country, $number] : null;
    }

    /** The same pipeline, first stage and status a lead added in the web CRM gets. A new business gets its default pipeline here. */
    private function pipelineDefaults(int $businessId): array
    {
        $pipeline = DB::table('lead_pipelines')->where('business_id', $businessId)->where('status', 'active')->orderByDesc('is_default')->first();
        if (! $pipeline) {
            $pipelineId = DB::table('lead_pipelines')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $businessId,
                'branch_id' => null, 'name' => 'Default Pipeline', 'is_default' => true, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            $pipeline = DB::table('lead_pipelines')->where('id', $pipelineId)->first();
        }
        $newStatus = DB::table('lead_statuses')->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $businessId))
            ->where('code', 'new')->orderByRaw('business_id IS NULL')->value('id');
        $stage = DB::table('lead_pipeline_stages')->where('pipeline_id', $pipeline->id)->orderBy('sort_order')->first();
        if (! $stage) {
            abort_unless($newStatus, 503, 'Lead statuses are not set up.');
            $stageId = DB::table('lead_pipeline_stages')->insertGetId(['pipeline_id' => $pipeline->id, 'lead_status_id' => $newStatus,
                'name' => 'New', 'code' => 'new', 'sort_order' => 1, 'win_probability' => 10, 'is_won' => false, 'is_lost' => false,
                'created_at' => now(), 'updated_at' => now()]);
            $stage = DB::table('lead_pipeline_stages')->where('id', $stageId)->first();
        }
        $statusId = $stage->lead_status_id ?: $newStatus;
        abort_unless($statusId, 503, 'Lead statuses are not set up.');

        return [(int) $pipeline->id, (int) $stage->id, (int) $statusId];
    }

    private function check(array $data, array $rules, array $messages = []): void
    {
        Validator::make($data, $rules, $messages)->validate();
    }
}
