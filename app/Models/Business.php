<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Business extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'businesses';

    public $timestamps = true;

    protected $fillable = [
        'public_id',
        'owner_user_id',
        'category_id',
        'name',
        'legal_name',
        'slug',
        'logo_path',
        'description',
        'website_url',
        'email',
        'phone_country_code',
        'phone',
        'gst_number',
        'pan_number_encrypted',
        'registration_number',
        'default_language_id',
        'timezone',
        'currency_code',
        'date_format',
        'fiscal_year_start_month',
        'training_percentage',
        'ai_enabled',
        'whatsapp_enabled',
        'status',
        'onboarding_completed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'owner_user_id' => 'integer',
            'category_id' => 'integer',
            'default_language_id' => 'integer',
            'fiscal_year_start_month' => 'integer',
            'training_percentage' => 'decimal:2',
            'ai_enabled' => 'boolean',
            'whatsapp_enabled' => 'boolean',
            'onboarding_completed_at' => 'datetime',
            'created_by' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function ownerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BusinessCategory::class, 'category_id');
    }

    public function defaultLanguage(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'default_language_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(BusinessUser::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'business_user')->withPivot(['role_id', 'employment_status', 'joined_at', 'is_primary'])->withTimestamps();
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }
}
