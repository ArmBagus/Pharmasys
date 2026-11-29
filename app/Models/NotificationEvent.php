<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationEvent extends Model
{
    protected $fillable = [
        'event_key',
        'event_type',
        'reference_type',
        'reference_id',
        'branch_id',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function notifications()
    {
        return $this->hasMany(AppNotification::class, 'notification_event_id');
    }
}