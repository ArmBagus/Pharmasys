<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesTarget extends Model
{
    protected $fillable = [
        'branch_id',
        'user_id',
        'period_month',
        'target_amount',
        'achieved_amount',
        'bonus_pct',
        'status',
    ];

    protected $casts = [
        'target_amount'   => 'decimal:2',
        'achieved_amount' => 'decimal:2',
        'bonus_pct'       => 'decimal:2',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function incentiveRecords()
    {
        return $this->hasMany(IncentiveRecord::class);
    }

    public function getAchievementPercentageAttribute(): float
    {
        if ($this->target_amount <= 0) {
            return 0;
        }
        return round(($this->achieved_amount / $this->target_amount) * 100, 2);
    }

    public function getTargetTypeLabelAttribute(): string
    {
        return $this->user_id ? 'Individu' : 'Cabang';
    }
}