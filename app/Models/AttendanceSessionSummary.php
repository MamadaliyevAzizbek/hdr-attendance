<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceSessionSummary extends Model
{
    protected $table = 'attendance_session_summaries';

    protected $fillable = [
        'employee_id',
        'entry_time',
        'exit_time',
        'late_minutes',
        'overtime_minutes',
        'worked_minutes',
        'row_salary',
    ];

    protected $casts = [
        'entry_time' => 'datetime',
        'exit_time' => 'datetime',
        'row_salary' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
