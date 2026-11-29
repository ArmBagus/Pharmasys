<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Sale extends Model
{
    protected $guarded = [];

    protected $casts = [
        'voided_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function cashier(): BelongsTo
    {
        $foreignKey = array_key_exists('cashier_id', $this->attributes)
            ? 'cashier_id'
            : (array_key_exists('user_id', $this->attributes) ? 'user_id' : 'created_by');

        return $this->belongsTo(User::class, $foreignKey);
    }

    public function voidedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function getSaleDateAttribute($value): Carbon
    {
        if (!empty($value)) {
            return Carbon::parse($value);
        }

        if (!empty($this->attributes['transaction_date'])) {
            return Carbon::parse($this->attributes['transaction_date']);
        }

        return $this->created_at ?? now();
    }

    public function getReceiptNumberAttribute(): string
    {
        return $this->attributes['invoice_number']
            ?? $this->attributes['sale_number']
            ?? $this->attributes['transaction_number']
            ?? ('TRX-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT));
    }

    public function getCustomerPaidAttribute(): float
    {
        return (float) ($this->attributes['amount_paid'] ?? $this->attributes['paid_amount'] ?? $this->total_amount);
    }
}