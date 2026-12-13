<?php

namespace App\Services\WebParity;

use Illuminate\Contracts\View\View;

/** Helpers for the plain list pages of the platform panel, which cover all businesses. */
trait ListsPlatformRecords
{
    use ListsSavedRecords;

    private function platformPage(string $title, string $subtitle, $rows, array $columns, array $links = [], ?string $note = null, array $metrics = [], ?array $rowRoute = null): View
    {
        return $this->page($title, $subtitle, $rows, $columns, $links, $note, $rowRoute)->with(['reportLayout' => 'layouts.super-admin', 'reportMetrics' => $metrics]);
    }

    /** Many yes/no columns are stored as text. */
    private function switches(object $row, array $fields, string $on = 'On', string $off = 'Off'): object
    {
        foreach ($fields as $field) {
            $row->$field = filter_var($row->$field, FILTER_VALIDATE_BOOLEAN) ? $on : $off;
        }

        return $row;
    }

    private function money(int|string|null $minor, ?string $currency): string
    {
        return trim(($currency ?: 'INR').' '.number_format(((int) $minor) / 100, 2));
    }
}
