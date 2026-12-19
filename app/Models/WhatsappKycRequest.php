<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A business's KYC submission for Official WhatsApp. Dhanode staff approve or reject it. */
class WhatsappKycRequest extends Model
{
    public const DOCUMENT_TYPES = [
        'registration' => 'Business registration proof (GST, Udyam, shop licence or incorporation)',
        'identity' => 'Owner or director ID proof (Aadhaar, PAN or passport)',
        'address' => 'Business address proof (electricity bill, bank statement or rent agreement)',
    ];

    protected $fillable = [
        'public_id', 'business_id', 'status', 'legal_name', 'business_type', 'registration_number', 'contact_name', 'contact_phone',
        'website', 'address', 'documents', 'notes', 'submitted_by', 'submitted_at', 'reviewed_by', 'reviewed_at', 'review_note',
    ];

    protected function casts(): array
    {
        return ['documents' => 'array', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    /** The submission that decides the business's state: the newest one. */
    public static function latestFor(int $businessId): ?self
    {
        return static::where('business_id', $businessId)->latest('id')->first();
    }

    public static function approvedFor(int $businessId): bool
    {
        return static::latestFor($businessId)?->status === 'approved';
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }
}
