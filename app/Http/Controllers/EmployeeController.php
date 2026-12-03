<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeePayment;
use App\Services\EmployeeWalletService;
use App\Services\PeriodReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $query = Employee::query()->with('workSchedule');
        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($qry) use ($q) {
                $qry->where('full_name', 'like', "%{$q}%")
                    ->orWhere('employee_code', 'like', "%{$q}%")
                    ->orWhere('department', 'like', "%{$q}%")
                    ->orWhere('position', 'like', "%{$q}%");
            });
        }
        if ($request->filled('active')) {
            $query->where('is_active', $request->boolean('active'));
        }
        $employees = $query->orderBy('full_name')->paginate(20);
        return view('employees.index', compact('employees'));
    }

    public function create()
    {
        $workSchedules = \App\Models\WorkSchedule::orderBy('name')->get();
        return view('employees.create', compact('workSchedules'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'hourly_rate' => $request->filled('hourly_rate') ? str_replace(' ', '', (string) $request->hourly_rate) : null,
            'second_visit_hourly_rate' => $request->filled('second_visit_hourly_rate') ? str_replace(' ', '', (string) $request->second_visit_hourly_rate) : null,
        ]);
        $valid = $request->validate([
            'full_name'         => 'required|string|max:255',
            'card_no'          => 'nullable|string|max:100',
            'department'       => 'nullable|string|max:255',
            'position'         => 'nullable|string|max:255',
            'pay_type'         => 'required|in:monthly,daily,weekly,hourly',
            'hourly_rate'      => 'nullable|numeric|min:0',
            'second_visit_hourly_rate' => 'nullable|numeric|min:0',
            'work_schedule_id' => 'required|exists:work_schedules,id',
            'is_active'        => 'boolean',
        ]);
        $valid['is_active'] = $request->boolean('is_active', true);
        $valid['work_schedule_id'] = $request->work_schedule_id ?: null;
        $valid['card_no'] = filled($valid['card_no'] ?? null) ? $valid['card_no'] : null;
        $valid['department'] = filled($valid['department'] ?? null) ? $valid['department'] : null;
        $valid['position'] = filled($valid['position'] ?? null) ? $valid['position'] : null;
        $valid['second_visit_hourly_rate'] = $request->second_visit_hourly_rate !== null && $request->second_visit_hourly_rate !== '' ? $request->second_visit_hourly_rate : null;
        $valid['employee_code'] = Employee::generateUniqueCode();

        $faceEmbedding = $this->parseFaceDescriptorFromRequest($request);
        if ($faceEmbedding === null) {
            return back()->withInput()->withErrors([
                'face_descriptor_json' => 'Yuz rasmi majburiy. Rasm yuklang va yuz tanilguncha kuting.',
            ]);
        }
        $valid['face_embedding'] = $faceEmbedding;

        Employee::create($valid);
        return redirect()->route('employees.index')->with('success', 'Hodim qo\'shildi.');
    }

    public function show(Request $request, Employee $employee)
    {
        $employee->load('workSchedule');
        $tab = $request->get('tab', 'report');
        if (! in_array($tab, ['report', 'payments'], true)) {
            $tab = 'report';
        }

        $periodReport = app(PeriodReportService::class);
        [$dateFrom, $dateTo] = $periodReport->resolveDateRange(
            $request->get('date_from'),
            $request->get('date_to')
        );
        $periodTotals = $periodReport->totalsForPeriod($dateFrom, $dateTo, (int) $employee->id);
        $periodLabel = $dateFrom->format('d.m.Y').' – '.$dateTo->format('d.m.Y');

        $wallet = app(EmployeeWalletService::class)->summary($employee);
        $earnedTotal = $wallet['earned'];
        $paidTotal = $wallet['paid'];
        $balance = $wallet['balance'];

        $payments = $employee->payments()->paginate(20)->withQueryString();

        return view('employees.show', compact(
            'employee',
            'dateFrom',
            'dateTo',
            'periodLabel',
            'periodTotals',
            'tab',
            'earnedTotal',
            'paidTotal',
            'balance',
            'payments'
        ));
    }

    public function storePayment(Request $request, Employee $employee)
    {
        $raw = str_replace(' ', '', (string) $request->input('amount', ''));
        $request->merge(['amount' => $raw !== '' ? $raw : null]);

        $valid = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'type' => 'required|in:payout,avans,jarima',
            'note' => 'nullable|string|max:255',
            'paid_at' => 'required|date',
        ]);

        app(EmployeeWalletService::class)->storeCashPayment(
            $employee,
            (float) $valid['amount'],
            $valid['type'],
            Carbon::parse($valid['paid_at']),
            $valid['note'] ?? null
        );

        return redirect()
            ->route('employees.show', ['employee' => $employee, 'tab' => 'payments'])
            ->with('success', 'To‘lov qayd etildi.');
    }

    public function destroyPayment(Employee $employee, EmployeePayment $payment)
    {
        app(EmployeeWalletService::class)->deletePayment($employee, $payment);

        return redirect()
            ->route('employees.show', ['employee' => $employee, 'tab' => 'payments'])
            ->with('success', 'To‘lov o‘chirildi.');
    }

    public function edit(Employee $employee)
    {
        $workSchedules = \App\Models\WorkSchedule::orderBy('name')->get();
        return view('employees.edit', compact('employee', 'workSchedules'));
    }

    public function update(Request $request, Employee $employee)
    {
        $request->merge([
            'hourly_rate' => $request->filled('hourly_rate') ? str_replace(' ', '', (string) $request->hourly_rate) : null,
            'second_visit_hourly_rate' => $request->filled('second_visit_hourly_rate') ? str_replace(' ', '', (string) $request->second_visit_hourly_rate) : null,
        ]);
        $valid = $request->validate([
            'full_name'         => 'required|string|max:255',
            'card_no'          => 'nullable|string|max:100',
            'department'       => 'nullable|string|max:255',
            'position'         => 'nullable|string|max:255',
            'pay_type'         => 'required|in:monthly,daily,weekly,hourly',
            'hourly_rate'      => 'nullable|numeric|min:0',
            'second_visit_hourly_rate' => 'nullable|numeric|min:0',
            'work_schedule_id' => 'nullable|exists:work_schedules,id',
            'is_active'        => 'boolean',
        ]);
        $valid['is_active'] = $request->boolean('is_active', true);
        $valid['work_schedule_id'] = $request->work_schedule_id ?: null;
        $valid['second_visit_hourly_rate'] = $request->second_visit_hourly_rate !== null && $request->second_visit_hourly_rate !== '' ? $request->second_visit_hourly_rate : null;
        // employee_code foydalanuvchi tomonidan o‘zgartirilmaydi

        if ($request->filled('face_descriptor_json')) {
            $faceEmbedding = $this->parseFaceDescriptorFromRequest($request);
            if ($faceEmbedding === null) {
                return back()->withInput()->withErrors([
                    'face_descriptor_json' => 'Yuz rasmi noto\'g\'ri. Boshqa rasm tanlang.',
                ]);
            }
            $valid['face_embedding'] = $faceEmbedding;
        }

        $employee->update($valid);
        return redirect()->route('employees.index')->with('success', 'Hodim yangilandi.');
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();
        return redirect()->route('employees.index')->with('success', 'Hodim o\'chirildi.');
    }

    public function avansEdit(Employee $employee)
    {
        return view('employees.avans', compact('employee'));
    }

    public function avansUpdate(Request $request, Employee $employee)
    {
        $raw = str_replace(' ', '', (string) $request->input('avans_sum', ''));
        $sum = $raw !== '' ? (float) $raw : null;
        $request->merge(['avans_sum' => $sum]);
        $valid = $request->validate([
            'avans_sum' => 'nullable|numeric|min:0',
        ]);
        $employee->update(['avans_sum' => $valid['avans_sum']]);
        return redirect()->route('employees.show', $employee)->with('success', 'Avans saqlandi.');
    }

    /**
     * Kunlik ish soati (tunni kesib o'tadigan smena 22:30→00:00 bo'lsa ham to'g'ri).
     */
    /**
     * @return array<int, float>|null
     */
    protected function parseFaceDescriptorFromRequest(Request $request): ?array
    {
        $raw = $request->input('face_descriptor_json');
        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || count($decoded) !== 128) {
            return null;
        }
        foreach ($decoded as $v) {
            if (!is_numeric($v)) {
                return null;
            }
        }

        return array_values(array_map(static fn ($v) => (float) $v, $decoded));
    }

    protected function getDailyWorkHours(\Carbon\Carbon $workStart, \Carbon\Carbon $workEnd): float
    {
        $startMin = $workStart->hour * 60 + $workStart->minute;
        $endMin = $workEnd->hour * 60 + $workEnd->minute;
        if ($endMin <= $startMin) {
            $minutes = (24 * 60 - $startMin) + $endMin;
        } else {
            $minutes = $endMin - $startMin;
        }
        return $minutes / 60;
    }
}
