<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'full_name',
        'employee_code',
        'card_no',
        'department',
        'position',
        'pay_type',
        'hourly_rate',
        'second_visit_hourly_rate',
        'work_schedule_id',
        'work_start_time',
        'work_end_time',
        'is_active',
        'avans_izoh',
        'avans_sum',
        'debt_balance',
        'face_embedding',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'hourly_rate' => 'decimal:2',
        'second_visit_hourly_rate' => 'decimal:2',
        'avans_sum' => 'decimal:2',
        'debt_balance' => 'decimal:2',
        'face_embedding' => 'array',
    ];

    public const PAY_TYPES = [
        'monthly' => 'Oylik',
        'daily'   => 'Kunlik',
        'weekly'  => 'Haftalik',
        'hourly'  => 'Soatbay',
    ];

    protected static function booted(): void
    {
        static::creating(function (Employee $employee) {
            if (blank($employee->employee_code)) {
                $employee->employee_code = static::generateUniqueCode();
            }
        });
    }

    /** Ichki kod — foydalanuvchiga ko‘rinmaydi, DB unique uchun. */
    public static function generateUniqueCode(): string
    {
        do {
            $code = 'H'.now()->format('ymd').strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while (static::where('employee_code', $code)->exists());

        return $code;
    }

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class)->orderBy('event_time', 'desc');
    }

    public function monthlySummaries(): HasMany
    {
        return $this->hasMany(MonthlySummary::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(EmployeePayment::class)->orderByDesc('paid_at')->orderByDesc('id');
    }

    public function workSchedule(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    /** Ish boshlanish vaqti — jadvaldan yoki eski ustundan */
    public function getWorkStartTimeAttribute($value): ?string
    {
        if ($this->work_schedule_id) {
            $schedule = $this->relationLoaded('workSchedule') ? $this->workSchedule : $this->workSchedule()->first();
            if ($schedule) {
                return $schedule->work_start_time;
            }
        }
        return $value ?? '08:00:00';
    }

    /** Ish tugash vaqti — jadvaldan yoki eski ustundan */
    public function getWorkEndTimeAttribute($value): ?string
    {
        if ($this->work_schedule_id) {
            $schedule = $this->relationLoaded('workSchedule') ? $this->workSchedule : $this->workSchedule()->first();
            if ($schedule) {
                return $schedule->work_end_time;
            }
        }
        return $value ?? '18:00:00';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
