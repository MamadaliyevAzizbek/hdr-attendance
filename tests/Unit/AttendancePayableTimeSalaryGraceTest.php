<?php

namespace Tests\Unit;

use App\Support\AttendancePayableTime;
use Tests\TestCase;

class AttendancePayableTimeSalaryGraceTest extends TestCase
{
    public function test_after_end_within_grace_counts_toward_normal_rate(): void
    {
        $buckets = AttendancePayableTime::salaryRateBucketsFromSplit([
            'base_minutes' => 100,
            'after_end_minutes' => 10,
        ]);
        $this->assertSame(110, $buckets['normal_rate_minutes']);
        $this->assertSame(0, $buckets['premium_rate_minutes']);
    }

    public function test_after_end_over_grace_entire_after_segment_premium(): void
    {
        $buckets = AttendancePayableTime::salaryRateBucketsFromSplit([
            'base_minutes' => 100,
            'after_end_minutes' => 11,
        ]);
        $this->assertSame(100, $buckets['normal_rate_minutes']);
        $this->assertSame(11, $buckets['premium_rate_minutes']);
    }

    public function test_hourly_row_salary_uses_buckets(): void
    {
        $split = ['base_minutes' => 60, 'after_end_minutes' => 11];
        $salary = AttendancePayableTime::hourlyRowSalaryFromSplit($split, 1000.0, 2000.0);
        $expected = (60 / 60.0) * 1000.0 + (11 / 60.0) * 2000.0;
        $this->assertEqualsWithDelta($expected, $salary, 0.001);
    }
}
