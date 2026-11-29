<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class SupplierProduct extends Model
{
    protected $table = 'supplier_products';

    protected $fillable = [
        'supplier_id',
        'product_id',
        'supplier_unit',
        'unit_multiplier',
        'latest_price',
        'normalized_unit_price',
        'is_preferred',
    ];

    protected $casts = [
        'supplier_id' => 'integer',
        'product_id' => 'integer',
        'unit_multiplier' => 'integer',
        'latest_price' => 'decimal:2',
        'normalized_unit_price' => 'decimal:2',
        'is_preferred' => 'boolean',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(SupplierPriceHistory::class);
    }
}
