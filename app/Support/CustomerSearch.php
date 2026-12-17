<?php

namespace App\Support;

/**
 * Finds customers by name (first, last or both together), email, mobile or customer ID, in any letter case.
 * Used by the web customer list and the mobile app. LOWER() and || work the same on PostgreSQL and SQLite.
 */
class CustomerSearch
{
    public static function apply($query, string $term, string $table = 'customers'): void
    {
        $term = trim((string) preg_replace('/\s+/u', ' ', $term));
        if ($term === '') {
            return;
        }
        // % and _ are searched as normal characters.
        $like = '%'.addcslashes(mb_strtolower($term), '%_\\').'%';
        $digits = (string) preg_replace('/\D+/', '', $term);
        $query->where(function ($scope) use ($table, $like, $digits, $term): void {
            $scope->whereRaw("LOWER({$table}.first_name || ' ' || COALESCE({$table}.last_name, '')) LIKE ? ESCAPE '\\'", [$like])
                ->orWhereRaw("LOWER(COALESCE({$table}.last_name, '')) LIKE ? ESCAPE '\\'", [$like])
                ->orWhereRaw("LOWER(COALESCE({$table}.email, '')) LIKE ? ESCAPE '\\'", [$like])
                ->orWhereRaw("LOWER({$table}.public_id) LIKE ? ESCAPE '\\'", [$like])
                ->orWhereRaw("{$table}.mobile LIKE ? ESCAPE '\\'", [$like]);
            // "98765 43210" still finds 9876543210.
            if (strlen($digits) >= 3 && $digits !== $term) {
                $scope->orWhere("{$table}.mobile", 'like', '%'.$digits.'%');
            }
        });
    }
}
