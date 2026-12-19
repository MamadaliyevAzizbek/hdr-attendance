<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\ManualAttendanceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ManualAttendanceController extends Controller
{
    public function store(Request $request, ManualAttendanceService $manualAttendance): JsonResponse
    {
        $validated = $request->validate([
            'record_mode' => 'required|string|in:pair,entry_only,exit_only',
            'employee_id' => 'required|exists:employees,id',
            'entry_at' => 'nullable|date',
            'exit_at' => 'nullable|date',
        ]);

        $employee = Employee::query()->whereKey($validated['employee_id'])->active()->first();
        if (!$employee) {
            return response()->json(['ok' => false, 'message' => 'Hodim topilmadi yoki nofaol.'], 422);
        }

        $tz = config('app.timezone');
        $mode = $validated['record_mode'];

        if ($mode === 'pair') {
            if (empty($validated['entry_at']) || empty($validated['exit_at'])) {
                return response()->json(['ok' => false, 'message' => 'Kirish va chiqish vaqtlarini kiriting.'], 422);
            }
            $entryAt = Carbon::parse($validated['entry_at'], $tz);
            $exitAt = Carbon::parse($validated['exit_at'], $tz);
            $result = $manualAttendance->record($employee, $entryAt, $exitAt);
        } elseif ($mode === 'entry_only') {
            if (empty($validated['entry_at'])) {
                return response()->json(['ok' => false, 'message' => 'Kirish vaqtini kiriting.'], 422);
            }
            $entryAt = Carbon::parse($validated['entry_at'], $tz);
            $result = $manualAttendance->record($employee, $entryAt, null);
        } else {
            if (empty($validated['exit_at'])) {
                return response()->json(['ok' => false, 'message' => 'Chiqish vaqtini kiriting.'], 422);
            }
            $exitAt = Carbon::parse($validated['exit_at'], $tz);
            $result = $manualAttendance->recordExitOnly($employee, $exitAt);
        }

        if (!$result['ok']) {
            return response()->json(['ok' => false, 'message' => $result['message']]);
        }

        $payload = ['ok' => true, 'message' => $result['message']];
        if (! empty($result['extra_pay'])) {
            $payload['extra_pay'] = $result['extra_pay'];
        }

        return response()->json($payload);
    }
}
