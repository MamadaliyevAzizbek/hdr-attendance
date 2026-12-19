<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\ExtraPaySession;
use App\Services\ExtraPayService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExtraPayController extends Controller
{
    public function __construct(
        protected ExtraPayService $extraPay
    ) {}

    public function eligible(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'employees' => $this->extraPay->eligibleEmployees(),
            'pending' => $this->extraPay->pendingPayloads(),
        ]);
    }

    public function start(Request $request): JsonResponse
    {
        $request->merge([
            'hourly_rate' => $request->filled('hourly_rate')
                ? str_replace(' ', '', (string) $request->hourly_rate)
                : null,
        ]);

        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'started_at' => ['required', 'date'],
            'hourly_rate' => ['required', 'numeric', 'min:0.01'],
        ]);

        $employee = Employee::query()->whereKey($data['employee_id'])->active()->first();
        if (! $employee) {
            return response()->json(['ok' => false, 'message' => 'Hodim topilmadi yoki nofaol.'], 422);
        }

        $startedAt = Carbon::parse($data['started_at'], config('app.timezone'));
        $result = $this->extraPay->start($employee, $startedAt, (float) $data['hourly_rate']);
        if (! $result['ok']) {
            return response()->json(['ok' => false, 'message' => $result['message']], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => $result['message'],
            'session' => $this->extraPay->payload($result['session']),
        ]);
    }

    public function settle(Request $request, ExtraPaySession $extraPaySession): JsonResponse
    {
        $data = $request->validate([
            'choice' => ['required', 'string', 'in:cash,monthly'],
        ]);

        $result = $this->extraPay->settle($extraPaySession, $data['choice']);
        if (! $result['ok']) {
            return response()->json(['ok' => false, 'message' => $result['message']], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => $result['message'],
            'session' => $this->extraPay->payload($result['session']),
        ]);
    }
}
