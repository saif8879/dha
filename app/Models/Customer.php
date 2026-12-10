<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'customers';

    public $timestamps = true;

    protected $fillable = [
        'public_id',
        'business_id',
        'primary_branch_id',
        'first_name',
        'last_name',
        'email',
        'mobile_country_code',
        'mobile',
        'gender',
        'birthdate',
        'anniversary_date',
        'preferred_language_id',
        'address',
        'city_id',
        'source_id',
        'lifecycle_status',
        'engagement_score',
        'reengagement_probability',
        'whatsapp_opt_in',
        'whatsapp_opt_in_at',
        'whatsapp_opt_out_at',
        'last_interaction_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'primary_branch_id' => 'integer',
            'birthdate' => 'date',
            'anniversary_date' => 'date',
            'preferred_language_id' => 'integer',
            'city_id' => 'integer',
            'source_id' => 'integer',
            'engagement_score' => 'decimal:4',
            'reengagement_probability' => 'decimal:4',
            'whatsapp_opt_in' => 'boolean',
            'whatsapp_opt_in_at' => 'datetime',
            'whatsapp_opt_out_at' => 'datetime',
            'last_interaction_at' => 'datetime',
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function primaryBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'primary_branch_id');
    }

    public function preferredLanguage(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'preferred_language_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class, 'source_id');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(CustomerService::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(CustomerConsent::class);
    }

    public function specialDates(): HasMany
    {
        return $this->hasMany(CustomerSpecialDate::class);
    }
}
