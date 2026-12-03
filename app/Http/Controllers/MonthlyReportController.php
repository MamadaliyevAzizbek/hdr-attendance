<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\MonthlySummaryService;
use App\Services\PeriodReportService;
use Illuminate\Http\Request;

class MonthlyReportController extends Controller
{
    public function __construct(
        protected MonthlySummaryService $summaryService,
        protected PeriodReportService $periodReport
    ) {}

    public function index(Request $request)
    {
        [$dateFrom, $dateTo] = $this->periodReport->resolveDateRange(
            $request->get('date_from'),
            $request->get('date_to')
        );

        $employeeId = $request->filled('employee_id') ? (int) $request->get('employee_id') : null;
        $periodTotals = $this->periodReport->totalsForPeriod($dateFrom, $dateTo, $employeeId);
        $periodLabel = $dateFrom->format('d.m.Y').' – '.$dateTo->format('d.m.Y');
        $employees = Employee::active()->orderBy('full_name')->get();

        return view('reports.monthly', compact(
            'employees',
            'dateFrom',
            'dateTo',
            'employeeId',
            'periodLabel',
            'periodTotals'
        ));
    }

    public function recalculate(Request $request)
    {
        $year = (int) $request->get('year', now()->year);
        $month = (int) $request->get('month', now()->month);
        $this->summaryService->calculateForMonth($year, $month);

        return back()->with('success', "{$year}-{$month} oyi hisobi hisoblandi.");
    }
}
