<?php

namespace App\Http\Controllers;

use App\Models\WorkSchedule;
use Illuminate\Http\Request;

class WorkScheduleController extends Controller
{
    public function index()
    {
        $schedules = WorkSchedule::withCount('employees')->orderBy('name')->get();
        return view('work_schedules.index', compact('schedules'));
    }

    public function create()
    {
        return view('work_schedules.create');
    }

    public function store(Request $request)
    {
        $valid = $request->validate([
            'name'            => 'required|string|max:255',
            'work_start_time' => 'required|date_format:H:i',
            'work_end_time'   => 'required|date_format:H:i',
            'lunch_break_start' => 'nullable|date_format:H:i|required_with:lunch_break_end',
            'lunch_break_end'   => 'nullable|date_format:H:i|required_with:lunch_break_start',
            'late_grace_minutes' => 'required|integer|min:0|max:120',
            'work_days'       => 'array',
            'work_days.*'     => 'integer|in:1,2,3,4,5,6,7',
        ]);
        $valid['work_start_time'] = $request->work_start_time . ':00';
        $valid['work_end_time'] = $request->work_end_time . ':00';
        if ($request->filled('lunch_break_start') && $request->filled('lunch_break_end')) {
            $valid['lunch_break_start'] = $request->lunch_break_start . ':00';
            $valid['lunch_break_end'] = $request->lunch_break_end . ':00';
        } else {
            $valid['lunch_break_start'] = null;
            $valid['lunch_break_end'] = null;
        }
        $valid['late_grace_minutes'] = (int) $request->late_grace_minutes;
        $valid['work_days'] = $request->work_days ? array_map('intval', array_values($request->work_days)) : [1, 2, 3, 4, 5];
        WorkSchedule::create($valid);
        return redirect()->route('work-schedules.index')->with('success', 'Ish jadvali qo\'shildi.');
    }

    public function edit(WorkSchedule $work_schedule)
    {
        return view('work_schedules.edit', ['schedule' => $work_schedule]);
    }

    public function update(Request $request, WorkSchedule $work_schedule)
    {
        $valid = $request->validate([
            'name'            => 'required|string|max:255',
            'work_start_time' => 'required|date_format:H:i',
            'work_end_time'   => 'required|date_format:H:i',
            'lunch_break_start' => 'nullable|date_format:H:i|required_with:lunch_break_end',
            'lunch_break_end'   => 'nullable|date_format:H:i|required_with:lunch_break_start',
            'late_grace_minutes' => 'required|integer|min:0|max:120',
            'work_days'       => 'array',
            'work_days.*'     => 'integer|in:1,2,3,4,5,6,7',
        ]);
        $valid['work_start_time'] = $request->work_start_time . ':00';
        $valid['work_end_time'] = $request->work_end_time . ':00';
        if ($request->filled('lunch_break_start') && $request->filled('lunch_break_end')) {
            $valid['lunch_break_start'] = $request->lunch_break_start . ':00';
            $valid['lunch_break_end'] = $request->lunch_break_end . ':00';
        } else {
            $valid['lunch_break_start'] = null;
            $valid['lunch_break_end'] = null;
        }
        $valid['late_grace_minutes'] = (int) $request->late_grace_minutes;
        $valid['work_days'] = $request->work_days ? array_map('intval', array_values($request->work_days)) : [1, 2, 3, 4, 5];
        $work_schedule->update($valid);
        return redirect()->route('work-schedules.index')->with('success', 'Ish jadvali yangilandi.');
    }

    public function destroy(WorkSchedule $work_schedule)
    {
        if ($work_schedule->employees()->count() > 0) {
            return redirect()->route('work-schedules.index')->with('error', 'Ushbu jadvalga biriktirilgan hodimlar bor. Avval hodimlardan jadvalni olib tashlang.');
        }
        $work_schedule->delete();
        return redirect()->route('work-schedules.index')->with('success', 'Ish jadvali o\'chirildi.');
    }
}
