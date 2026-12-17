<?php

namespace App\Services\Crm;

/**
 * Finds leads by name (first, last or both together), mobile, email, company or requirement, in any letter case.
 * Used by the web lead list and the mobile app. LOWER() and || work the same on PostgreSQL and SQLite.
 */
class LeadSearch
{
    public static function apply($query, string $term, string $table = 'leads'): void
    {
        $term = trim((string) preg_replace('/\s+/u', ' ', $term));
        if ($term === '') {
            return;
        }
        $like = '%'.mb_strtolower($term).'%';
        $digits = (string) preg_replace('/\D+/', '', $term);
        $query->where(function ($scope) use ($table, $term, $like, $digits): void {
            $scope->whereRaw("LOWER(COALESCE({$table}.first_name, '') || ' ' || COALESCE({$table}.last_name, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE({$table}.last_name, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE({$table}.email, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE({$table}.company_name, '')) LIKE ?", [$like])
                ->orWhereRaw("LOWER(COALESCE({$table}.requirement, '')) LIKE ?", [$like])
                ->orWhere("{$table}.mobile", 'like', '%'.$term.'%');
            // "98765 43210" still finds 9876543210.
            if (strlen($digits) >= 3 && $digits !== $term) {
                $scope->orWhere("{$table}.mobile", 'like', '%'.$digits.'%');
            }
        });
    }
}
