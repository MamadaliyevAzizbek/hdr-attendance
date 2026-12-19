<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LiveAttendanceController extends Controller
{
    /**
     * Real-vaqt sahifa (avtomatik yangilanadi)
     */
    public function index()
    {
        return view('attendance.live');
    }

    /**
     * JSON: hozir ishdagilar va so'nggi harakatlar (AJAX polling uchun)
     */
    public function data(Request $request)
    {
        app(\App\Services\AutoExitAtWorkEndService::class)->closeDueOpenSessions();

        $today = Carbon::today();

        // Bugun kirgan, lekin hali chiqmaganlar = hozir ishda
        $enteredIds = AttendanceLog::whereDate('event_time', $today)
            ->where('event_type', 'entry')
            ->pluck('employee_id');
        $exitedIds = AttendanceLog::whereDate('event_time', $today)
            ->where('event_type', 'exit')
            ->pluck('employee_id');
        $nowInIds = $enteredIds->diff($exitedIds)->unique()->values();

        $nowIn = Employee::with(['attendanceLogs' => function ($q) use ($today) {
            $q->whereDate('event_time', $today)->where('event_type', 'entry')->latest('event_time')->limit(1);
        }])
            ->whereIn('id', $nowInIds)
            ->get()
            ->map(function ($emp) {
                $lastEntry = $emp->attendanceLogs->first();
                return [
                    'id' => $emp->id,
                    'full_name' => $emp->full_name,
                    'employee_code' => $emp->employee_code,
                    'entered_at' => $lastEntry ? $lastEntry->event_time->format('H:i:s') : null,
                ];
            });

        // So'nggi 50 ta harakat
        $recent = AttendanceLog::with('employee')
            ->orderBy('event_time', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'employee_name' => $log->employee->full_name ?? '-',
                    'employee_code' => $log->employee->employee_code ?? '-',
                    'event_time' => $log->event_time->format('d.m.Y H:i:s'),
                    'event_type' => $log->event_type,
                    'event_type_label' => $log->event_type === 'entry' ? 'Kirish' : 'Chiqish',
                ];
            });

        return response()->json([
            'now_in' => $nowIn,
            'recent' => $recent,
            'updated_at' => now()->format('H:i:s'),
        ]);
    }
}
