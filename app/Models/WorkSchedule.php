<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkSchedule extends Model
{
    protected $fillable = [
        'name',
        'work_start_time',
        'work_end_time',
        'lunch_break_start',
        'lunch_break_end',
        'late_grace_minutes',
        'work_days',
    ];

    protected $casts = [
        'work_days' => 'array', // [1,2,3,4,5] 1=Dushanba .. 7=Yakshanba
        'late_grace_minutes' => 'integer',
    ];

    public const DAY_NAMES = [
        1 => 'Dushanba',
        2 => 'Seshanba',
        3 => 'Chorshanba',
        4 => 'Payshanba',
        5 => 'Juma',
        6 => 'Shanba',
        7 => 'Yakshanba',
    ];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'work_schedule_id');
    }

    /** Berilgan hafta kuni (1-7) ish kuni yoki yo'q */
    public function isWorkDay(int $dayOfWeek): bool
    {
        $days = $this->work_days ?? [1, 2, 3, 4, 5];
        return in_array($dayOfWeek, $days, true);
    }

    /** Carbon::MONDAY=1 ... Carbon::SUNDAY=7 - Carbon uses same 1-7 for Mon-Sun in iso */
    public function countWorkDaysInMonth(int $year, int $month): int
    {
        $start = \Carbon\Carbon::create($year, $month, 1);
        $end = $start->copy()->endOfMonth();
        $count = 0;
        while ($start <= $end) {
            if ($this->isWorkDay((int) $start->format('N'))) {
                $count++;
            }
            $start->addDay();
        }
        return $count;
    }
}
