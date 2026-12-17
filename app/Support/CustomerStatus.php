<?php

namespace App\Support;

/** Names and badge colours of customer statuses, kept in one place so every page shows them the same way. */
class CustomerStatus
{
    public const LABELS = [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'at_risk' => 'At risk',
        'blocked' => 'Blocked',
    ];

    /** Green for active, amber for at risk, grey for inactive and red for blocked. */
    private const BADGES = [
        'active' => 'bg-success-subtle text-success border border-success-subtle',
        'inactive' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        'at_risk' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'blocked' => 'bg-danger-subtle text-danger border border-danger-subtle',
    ];

    public static function label(?string $status): string
    {
        $status = strtolower(trim((string) $status));

        return self::LABELS[$status] ?? ($status === '' ? 'Not set' : ucfirst(str_replace('_', ' ', $status)));
    }

    public static function badge(?string $status): string
    {
        return self::BADGES[strtolower(trim((string) $status))] ?? self::BADGES['inactive'];
    }
}
