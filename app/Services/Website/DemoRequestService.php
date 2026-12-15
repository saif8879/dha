<?php

namespace App\Services\Website;

use App\Services\Auth\OtpCodeService;
use App\Services\Crm\LeadNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * "Book free demo" on the public website: the visitor proves the mobile number with an SMS code,
 * then the request is saved in Dhanode's CRM or the platform inbox. Email is optional.
 */
class DemoRequestService
{
    private const PURPOSE = 'website_demo';

    private const SOURCE = 'website_demo_form';

    public function __construct(
        private readonly OtpCodeService $codes,
        private readonly LeadNotificationService $notifications,
    ) {}

    public function sendCode(string $countryCode, string $phone): void
    {
        $this->codes->issue(null, 'mobile', $countryCode.$phone, self::PURPOSE);
    }

    public function checkCode(string $countryCode, string $phone, string $code): void
    {
        $this->codes->consume(null, $countryCode.$phone, self::PURPOSE, $code);
    }

    /** @param array{name: string, business?: ?string, industry: string} $data */
    public function save(array $data, string $countryCode, string $phone): array
    {
        $lead = $this->attempt('CRM', function () use ($data, $countryCode, $phone) {
            $target = $this->crmTarget();

            return $target ? $this->createLead($target, $data, $countryCode, $phone) : false;
        });

        // Keep a durable copy when there is no CRM lead, even if the mailer falls back to logging.
        $inbox = null;
        if (! $lead) {
            $inbox = $this->attempt('inbox', fn () => DB::table('website_demo_requests')->insertGetId([
                'name' => $data['name'], 'business' => $data['business'] ?? null,
                'mobile' => $countryCode.$phone, 'industry' => $data['industry'], 'created_at' => now(),
            ]));
        }

        $mailed = $this->attempt('email', fn () => $this->mail($data, $countryCode, $phone));
        if (! $lead && ! $inbox && ! $mailed) {
            throw new HttpException(503, 'We could not save your request. Please try again, or call us.');
        }

        return compact('lead', 'inbox');
    }

    public function recordBooking(array $target, string $time): void
    {
        // Google already confirmed the invitation. A failed local update must not prompt a second booking.
        $this->attempt('booking history', function () use ($target, $time) {
            if (! empty($target['inbox'])) {
                return DB::table('website_demo_requests')->where('id', $target['inbox'])->update(['booked_for' => $time]);
            }
            if (! empty($target['lead'])) {
                $lead = DB::table('leads')->where('id', $target['lead'])->whereNull('deleted_at')->first(['id', 'business_id']);
                if ($lead) {
                    return DB::table('lead_activities')->insert([
                        'public_id' => (string) Str::ulid(), 'business_id' => $lead->business_id, 'lead_id' => $lead->id,
                        'activity_type' => 'meeting', 'subject' => 'Google Meet demo booked', 'description' => $time,
                        'activity_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }

            return false;
        });
    }

    private function attempt(string $destination, callable $deliver): int|bool
    {
        try {
            return $deliver();
        } catch (Throwable $exception) {
            // Database exception messages can contain the visitor's full contact details.
            logger()->error("Website demo {$destination} failed.", ['type' => $exception::class, 'code' => $exception->getCode()]);

            return false;
        }
    }

    private function createLead(object $target, array $data, string $countryCode, string $phone): int
    {
        $leadId = DB::transaction(function () use ($target, $data, $countryCode, $phone): int {
            DB::table('lead_sources')->insertOrIgnore(['business_id' => $target->business_id, 'code' => self::SOURCE, 'name' => 'Website demo form',
                'source_type' => 'website', 'is_system' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            [$first, $last] = array_pad(preg_split('/\s+/u', trim($data['name']), 2), 2, null);

            $id = DB::table('leads')->insertGetId([
                'public_id' => (string) Str::ulid(), 'business_id' => $target->business_id, 'pipeline_id' => $target->pipeline_id,
                'stage_id' => $target->stage_id, 'status_id' => $target->status_id,
                'source_id' => DB::table('lead_sources')->where('business_id', $target->business_id)->where('code', self::SOURCE)->value('id'),
                'first_name' => $first, 'last_name' => $last, 'mobile_country_code' => $countryCode, 'mobile' => $phone,
                'company_name' => $data['business'] ?? null, 'requirement' => 'Asked for a free demo on the website. Industry: '.$data['industry'].'.',
                'currency' => 'INR', 'priority' => 'HIGH', 'ai_score' => 0, 'final_score' => 0,
                'metadata' => json_encode([
                    'origin' => self::SOURCE, 'industry' => $data['industry'], 'mobile_verified' => true,
                    'possible_duplicate_ids' => DB::table('leads')->where('business_id', $target->business_id)->where('mobile', $phone)
                        ->where(fn ($q) => $q->whereNull('mobile_country_code')->orWhere('mobile_country_code', $countryCode))->whereNull('deleted_at')
                        ->latest('id')->limit(5)->pluck('public_id')->all(),
                ]),
                'last_activity_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('lead_activities')->insert(['public_id' => (string) Str::ulid(), 'business_id' => $target->business_id, 'lead_id' => $id,
                'activity_type' => 'lead_created', 'subject' => 'Demo requested', 'description' => 'Booked from the website. The mobile number was verified by SMS.',
                'activity_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

            return $id;
        });

        try {
            $this->notifications->changed($leadId);
        } catch (Throwable $exception) {
            report($exception); // The lead is saved. A failed alert must not tell the visitor that the booking failed.
        }

        return $leadId;
    }

    /** Dhanode's own CRM business, with the pipeline, stage and status a new lead starts in. */
    private function crmTarget(): ?object
    {
        $publicId = config('services.website.leads_business_id');
        if (! $publicId) {
            return null;
        }
        $businessId = DB::table('businesses')->where('public_id', $publicId)->whereNull('deleted_at')->value('id');
        $stage = DB::table('lead_pipelines')->join('lead_pipeline_stages', 'lead_pipeline_stages.pipeline_id', '=', 'lead_pipelines.id')
            ->where('lead_pipelines.business_id', $businessId)->where('lead_pipelines.status', 'active')->whereNull('lead_pipelines.branch_id')
            ->orderByDesc('lead_pipelines.is_default')->orderBy('lead_pipelines.id')->orderBy('lead_pipeline_stages.sort_order')
            ->first(['lead_pipelines.id as pipeline_id', 'lead_pipeline_stages.id as stage_id', 'lead_pipeline_stages.lead_status_id']);
        $statusId = $stage?->lead_status_id ?: DB::table('lead_statuses')->where('code', 'new')
            ->where(fn ($q) => $q->whereNull('business_id')->orWhere('business_id', $businessId))->value('id');
        if (! $businessId || ! $stage || ! $statusId) {
            logger()->error('WEBSITE_LEADS_BUSINESS_ID does not point to a business with an active lead pipeline.');

            return null;
        }

        return (object) ['business_id' => (int) $businessId, 'pipeline_id' => $stage->pipeline_id, 'stage_id' => $stage->stage_id, 'status_id' => $statusId];
    }

    private function mail(array $data, string $countryCode, string $phone): bool
    {
        if (! $recipient = $this->mailRecipient()) {
            return false;
        }
        $lines = ['Name: '.$data['name'], 'Business: '.($data['business'] ?? '-'), 'Mobile (verified): '.$countryCode.' '.$phone, 'Industry: '.$data['industry']];

        return Mail::raw(implode("\n", $lines), fn ($mail) => $mail->to($recipient)->subject('Dhanode demo request')) !== null;
    }

    private function mailRecipient(): ?string
    {
        $sends = ! in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['log', 'array', null], true);

        return $sends ? (config('mail.website_enquiry_address') ?: null) : null;
    }
}
