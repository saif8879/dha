<?php

namespace App\Services\Google;

final class GoogleSheets
{
    public const COLUMNS = ['name' => 'Full name', 'email' => 'Email', 'phone' => 'Phone', 'company' => 'Company', 'notes' => 'Enquiry', 'consent' => 'WhatsApp opt-in (yes or true)'];

    public function __construct(private GoogleClient $api) {}

    private function values(string $token, string $id, string $tab, string $range): array
    {
        $a1 = "'".str_replace("'", "''", $tab)."'!".$range;
        $url = 'https://sheets.googleapis.com/v4/spreadsheets/'.rawurlencode($id).'/values/'.rawurlencode($a1);

        return $this->api->request($token, $url)['values'] ?? [];
    }

    public function headers(string $token, string $id, string $tab): array
    {
        $row = $this->values($token, $id, $tab, 'A1:AZ1')[0] ?? [];
        if (! array_filter($row)) {
            throw new GoogleFailure('No headings found in row 1. Check the tab name and column headings.');
        }

        return array_map(fn ($value) => trim((string) $value), $row);
    }

    public function leads(string $token, array $options): \Generator
    {
        $id = $options['sheet'];
        $tab = $options['tab'];
        $headers = $this->headers($token, $id, $tab);
        foreach ($options['map'] as $field => $index) {
            if (($headers[$index] ?? null) !== $options['headers'][$field]) {
                throw new GoogleFailure('A mapped column changed. Inspect the sheet again and save the mapping.');
            }
        }

        // Use the actual grid size. Empty batches in the middle do not end an import.
        $meta = $this->api->request($token, "https://sheets.googleapis.com/v4/spreadsheets/$id?fields=sheets(properties(title,gridProperties(rowCount)))");
        $rows = collect($meta['sheets'] ?? [])->firstWhere('properties.title', $tab)['properties']['gridProperties']['rowCount'] ?? null;
        if (! $rows) {
            throw new GoogleFailure('Check the exact sheet tab name, including capitalization.');
        }
        for ($start = 2; $start <= $rows; $start += 500) {
            $range = 'A'.$start.':AZ'.min($rows, $start + 499);
            foreach ($this->values($token, $id, $tab, $range) as $row) {
                $lead = [];
                foreach ($options['map'] as $field => $index) {
                    $lead[$field] = trim((string) ($row[$index] ?? ''));
                }
                if (array_filter($lead)) {
                    yield $lead;
                }
            }
        }
    }
}
