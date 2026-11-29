<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IncentiveRecord extends Model
{
    protected $fillable = [
        'branch_id',
        'user_id',
        'sales_target_id',
        'period_month',
        'sales_achieved',
        'incentive_amount',
        'status',
    ];

    protected $casts = [
        'sales_achieved'   => 'decimal:2',
        'incentive_amount' => 'decimal:2',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function salesTarget()
    {
        return $this->belongsTo(SalesTarget::class);
    }
}