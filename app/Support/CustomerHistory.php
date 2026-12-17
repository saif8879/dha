<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Turns a saved customer history entry into plain words, for example "Status: Active to At risk". */
class CustomerHistory
{
    private const TITLES = [
        'customer.created' => 'Customer added',
        'customer.updated' => 'Details changed',
        'customer.status_changed' => 'Status changed',
        'customer.deleted' => 'Customer removed',
        'customer.preferences_updated' => 'Contact preferences saved',
        'customer.special_date_created' => 'Special date added',
        'customer.special_date_updated' => 'Special date changed',
        'customer.special_date_deleted' => 'Special date removed',
    ];

    /** Saved fields that are shown, in this order. Other saved fields are left out. */
    private const FIELDS = [
        'lifecycle_status' => 'Status',
        'name' => 'Name',
        'first_name' => 'First name',
        'last_name' => 'Last name',
        'mobile' => 'Mobile',
        'email' => 'Email',
        'address' => 'Address',
        'linkedin_profile_url' => 'LinkedIn profile',
        'whatsapp_opt_in' => 'WhatsApp messages',
        'preferred_contact_channel' => 'Preferred way to contact',
        'event_name' => 'Occasion',
        'event_date' => 'Date',
    ];

    public static function title(string $event): string
    {
        return self::TITLES[$event] ?? Str::ucfirst(str_replace('_', ' ', Str::afterLast($event, '.')));
    }

    /** One line per changed field. A field only in the old values (a removed record) is not shown. */
    public static function changes(string $event, mixed $old, mixed $new): array
    {
        $old = self::values($old);
        $new = self::values($new);
        $lines = [];
        foreach (self::FIELDS as $field => $label) {
            if (! array_key_exists($field, $new)) {
                continue;
            }
            $after = self::show($field, $new[$field]);
            if (array_key_exists($field, $old)) {
                $before = self::show($field, $old[$field]);
                if ($before !== $after) {
                    $lines[] = "{$label}: {$before} to {$after}";
                }
            } elseif ($event !== 'customer.updated' && $event !== 'customer.status_changed') {
                $lines[] = "{$label}: {$after}";
            }
        }

        return $lines;
    }

    private static function values(mixed $values): array
    {
        $values = is_string($values) ? json_decode($values, true) : $values;

        return is_array($values) ? $values : [];
    }

    private static function show(string $field, mixed $value): string
    {
        if ($field === 'lifecycle_status') {
            return CustomerStatus::label(is_scalar($value) ? (string) $value : null);
        }
        if ($field === 'whatsapp_opt_in') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Allowed' : 'Not allowed';
        }
        if (! is_scalar($value) || trim((string) $value) === '') {
            return 'Not set';
        }
        $value = trim((string) $value);
        if ($field === 'event_date' && preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            return Carbon::parse($value)->format('d M Y');
        }
        if ($field === 'preferred_contact_channel') {
            return Str::ucfirst(str_replace('_', ' ', $value));
        }

        return Str::limit(preg_replace('/\s+/', ' ', $value), 120);
    }
}
