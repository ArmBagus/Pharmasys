<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $table = 'suppliers';

    protected $fillable = [
        'company_id',
        'supplier_code',
        'supplier_name',
        'contact_person',
        'phone',
        'address',
        'payment_term_days',
        'is_active',
    ];

    protected $casts = [
        'company_id' => 'integer',
        'payment_term_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function supplierProducts(): HasMany
    {
        return $this->hasMany(SupplierProduct::class);
    }

    
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'supplier_products',
            'supplier_id',
            'product_id'
        )->withPivot([
            'supplier_unit',
            'unit_multiplier',
            'latest_price',
            'normalized_unit_price',
            'is_preferred',
        ])->withTimestamps();
    }

}
