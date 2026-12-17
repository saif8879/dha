<?php

namespace App\Services\WebParity;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Helpers for the plain list pages of the business panel. */
trait ListsSavedRecords
{
    private function page(string $title, string $subtitle, $rows, array $columns, array $links, ?string $note = null, ?array $rowRoute = null, ?array $rowForm = null): View
    {
        return view('admin.live-records', ['reportTitle' => $title, 'reportSubtitle' => $subtitle, 'reportRows' => $rows, 'reportColumns' => $columns, 'reportLinks' => $links, 'reportNote' => $note, 'reportRowRoute' => $rowRoute, 'reportRowForm' => $rowForm]);
    }

    /** Records of the selected branch, and those that belong to the whole business. */
    private function inBranch(Builder $query, string $column): Builder
    {
        return $query->when(session('active_branch_id'), fn ($q, $branch) => $q->where(fn ($s) => $s->where($column, $branch)->orWhereNull($column)));
    }

    private function labels(object $row, array $fields): object
    {
        foreach ($fields as $field) {
            $row->$field = filled($row->$field) ? Str::ucfirst(Str::lower(str_replace('_', ' ', $row->$field))) : null;
        }

        return $row;
    }

    /** Many of these dates are stored as text. */
    private function dates(object $row, array $fields): object
    {
        foreach ($fields as $field) {
            $row->$field = filled($row->$field) ? rescue(fn () => Carbon::parse($row->$field)->format('d M Y, h:i A'), $row->$field, false) : null;
        }

        return $row;
    }
}
