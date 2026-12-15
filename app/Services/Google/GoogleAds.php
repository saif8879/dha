<?php

namespace App\Services\Google;

final class GoogleAds
{
    public function __construct(private GoogleClient $api) {}

    private function call(string $token, array $options, string $method, array $body): array
    {
        $version = config('google.ads_version');
        $url = "https://googleads.googleapis.com/$version/customers/{$options['customer']}/$method";
        $headers = empty($options['manager']) ? [] : ['login-customer-id' => $options['manager']];

        return $this->api->request($token, $url, $body, $headers);
    }

    private function search(string $token, array $options, string $query): \Generator
    {
        $body = ['query' => $query];
        do {
            $page = $this->call($token, $options, 'googleAds:search', $body);
            yield from $page['results'] ?? [];
            $body['pageToken'] = $page['nextPageToken'] ?? null;
        } while ($body['pageToken']);
    }

    public function reportingPeriod(string $token, array $options): array
    {
        // LAST_30_DAYS excludes today. Use the Ads account's date for both queries.
        $row = $this->search($token, $options, 'SELECT customer.time_zone FROM customer LIMIT 1')->current();
        $zone = $row['customer']['timeZone'] ?? null;
        if (! $zone) {
            throw new GoogleFailure('Could not determine the reporting time zone. Check the Ads customer ID.');
        }
        $today = now($zone)->toImmutable();

        return ['from' => $today->subDays(29)->toDateString(), 'to' => $today->toDateString(), 'timezone' => $zone];
    }

    public function campaigns(string $token, array $options, array $period): array
    {
        $query = "SELECT campaign.id, campaign.name, campaign.status, customer.currency_code,
            metrics.cost_micros, metrics.impressions, metrics.clicks, metrics.conversions
            FROM campaign WHERE segments.date BETWEEN '{$period['from']}' AND '{$period['to']}' AND campaign.status != 'REMOVED'";
        $campaigns = [];
        foreach ($this->search($token, $options, $query) as $row) {
            $campaign = $row['campaign'];
            $metrics = $row['metrics'] ?? [];
            $campaigns[$campaign['id']] = [
                'name' => $campaign['name'], 'status' => $campaign['status'],
                'currency' => $row['customer']['currencyCode'],
                'spend' => ($metrics['costMicros'] ?? 0) / 1000000,
                'impressions' => (int) ($metrics['impressions'] ?? 0),
                'clicks' => (int) ($metrics['clicks'] ?? 0),
                'conversions' => (float) ($metrics['conversions'] ?? 0),
                'forms' => 0,
            ];
        }

        return $campaigns;
    }

    public function leads(string $token, array $options, array $period): \Generator
    {
        $query = "SELECT lead_form_submission_data.id, lead_form_submission_data.campaign,
            lead_form_submission_data.lead_form_submission_fields, lead_form_submission_data.submission_date_time
            FROM lead_form_submission_data WHERE lead_form_submission_data.submission_date_time BETWEEN '{$period['from']}' AND '{$period['to']}'";
        foreach ($this->search($token, $options, $query) as $row) {
            $entry = $row['leadFormSubmissionData'];
            $fields = array_column($entry['leadFormSubmissionFields'] ?? [], 'fieldValue', 'fieldType');
            yield [
                'id' => $options['customer'].':'.$entry['id'],
                'campaign' => basename($entry['campaign'] ?? ''),
                'name' => $fields['FULL_NAME'] ?? trim(($fields['FIRST_NAME'] ?? '').' '.($fields['LAST_NAME'] ?? '')),
                'company' => $fields['COMPANY_NAME'] ?? null,
                'phone' => $fields['PHONE_NUMBER'] ?? $fields['WORK_PHONE'] ?? null,
                'email' => $fields['EMAIL'] ?? $fields['WORK_EMAIL'] ?? null,
                'submitted' => $entry['submissionDateTime'] ?? null,
            ];
        }
    }

    public function changeStatus(string $token, array $options, string $campaign, string $status): void
    {
        $result = $this->call($token, $options, 'campaigns:mutate', ['operations' => [[
            'updateMask' => 'status', 'update' => [
                'resourceName' => "customers/{$options['customer']}/campaigns/$campaign",
                'status' => $status,
            ],
        ]]]);
        if (empty($result['results'][0]['resourceName'])) {
            throw new GoogleFailure('Google did not confirm the campaign change. Sync again before retrying.');
        }
    }
}
