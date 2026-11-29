<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierPriceHistory extends Model
{
    protected $table = 'supplier_price_histories';

    protected $fillable = [
        'supplier_product_id',
        'old_price',
        'new_price',
        'diff_pct',
        'is_flagged',
    ];

    protected $casts = [
        'supplier_product_id' => 'integer',
        'old_price' => 'decimal:2',
        'new_price' => 'decimal:2',
        'diff_pct' => 'decimal:2',
        'is_flagged' => 'boolean',
    ];

    public function supplierProduct(): BelongsTo
    {
        return $this->belongsTo(SupplierProduct::class);
    }
}
