<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlySummary extends Model
{
    protected $fillable = [
        'employee_id',
        'year',
        'month',
        'work_days',
        'present_days',
        'total_hours',
        'overtime_hours',
        'late_count',
        'early_leave_count',
        'late_total_minutes',
        'overtime_total_minutes',
        'second_visit_minutes',
        'second_visit_salary',
        'calculated_salary',
    ];

    protected $casts = [
        'total_hours' => 'decimal:2',
        'overtime_hours' => 'decimal:2',
        'second_visit_salary' => 'decimal:2',
        'calculated_salary' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function getMonthNameAttribute(): string
    {
        $months = [
            1 => 'Yanvar', 2 => 'Fevral', 3 => 'Mart', 4 => 'Aprel',
            5 => 'May', 6 => 'Iyun', 7 => 'Iyul', 8 => 'Avgust',
            9 => 'Sentabr', 10 => 'Oktabr', 11 => 'Noyabr', 12 => 'Dekabr',
        ];
        return $months[$this->month] ?? (string) $this->month;
    }
}
