<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    protected $table = 'invoices';

    public $timestamps = true;

    protected $fillable = [
        'public_id',
        'business_id',
        'order_id',
        'invoice_number',
        'invoice_date',
        'due_date',
        'subtotal_minor',
        'tax_minor',
        'total_minor',
        'currency',
        'billing_details',
        'file_path',
        'status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'order_id' => 'integer',
            'subtotal_minor' => 'integer',
            'tax_minor' => 'integer',
            'total_minor' => 'integer',
            'billing_details' => 'array',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
