<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        app(\App\Services\AutoExitAtWorkEndService::class)->closeDueOpenSessions();

        $query = AttendanceLog::with('employee')->orderBy('event_time', 'desc');

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        // Bitta sana: tanlansa shu kun; bo‘sh bo‘lsa oxirgi yozuvlar
        $date = null;
        if ($request->filled('date')) {
            $date = Carbon::parse($request->date)->toDateString();
            $query->whereDate('event_time', $date);
        } elseif ($request->filled('date_from') || $request->filled('date_to')) {
            // Eski havolalar uchun moslik
            if ($request->filled('date_from')) {
                $query->whereDate('event_time', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('event_time', '<=', $request->date_to);
            }
        }

        $logs = $query->paginate(50);
        $employees = Employee::active()->orderBy('full_name')->get(['id', 'full_name', 'employee_code']);
        return view('attendance.index', compact('logs', 'employees', 'date'));
    }

    public function today()
    {
        app(\App\Services\AutoExitAtWorkEndService::class)->closeDueOpenSessions();

        $today = Carbon::today();
        $logs = AttendanceLog::with('employee')
            ->whereDate('event_time', $today)
            ->orderBy('event_time', 'desc')
            ->paginate(100);
        return view('attendance.today', compact('logs', 'today'));
    }
}
