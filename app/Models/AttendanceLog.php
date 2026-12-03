<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceLog extends Model
{
    protected $fillable = [
        'employee_id',
        'event_time',
        'event_type',
        'door_name',
        'hikvision_event_id',
        'raw_data',
    ];

    protected $casts = [
        'event_time' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function scopeEntry($query)
    {
        return $query->where('event_type', 'entry');
    }

    public function scopeExit($query)
    {
        return $query->where('event_type', 'exit');
    }

    public function scopeInPeriod($query, $from, $to)
    {
        return $query->whereBetween('event_time', [$from, $to]);
    }
}
