@extends('layouts.app')

@section('title', 'Bosh sahifa')

@section('content')
<h1 class="page-title">Bosh sahifa</h1>
<p class="page-subtitle">Davomat va hodimlar bo‘yicha qisqa ma’lumot</p>

@include('partials.manual_attendance_modal', [
    'employees' => $employeesForManual ?? collect(),
    'storeUrl' => route('attendance.manual.store'),
    'attendanceTbodyRefreshUrl' => route('dashboard.attendance.tbody'),
    'openButtonPlacement' => 'none',
])

@include('partials.face_camera_tool', [
    'identifyUrl' => route('attendance.face.identify'),
    'recordUrl' => route('attendance.face.record'),
    'mode' => 'checkin',
    'cardTitle' => 'Kamera bilan davomat',
    'intro' => '«Davomat qilish» — to‘liq ekranda kamera ochiladi, «Suratga olish» dan keyin yuz taniladi, so‘ngra «Kirish» yoki «Chiqish». Yuz bazada: ' . (int) ($employeesWithFace ?? 0) . ' ta hodim.',
    'attendanceTbodyRefreshUrl' => route('dashboard.attendance.tbody'),
    'withManualLink' => true,
    'withExtraPay' => true,
])

@include('partials.extra_pay_modal', [
    'eligibleUrl' => route('attendance.extra-pay.eligible'),
    'startUrl' => route('attendance.extra-pay.start'),
    'settleUrlTemplate' => url('attendance/extra-pay/__ID__/settle'),
    'attendanceTbodyRefreshUrl' => route('dashboard.attendance.tbody'),
])

<div class="stats-row" style="margin-bottom: 22px;">
    <div class="stat-card stat-card--primary">
        <div class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <div class="label">Jami hodimlar</div>
        <div class="value">{{ $totalEmployees }}</div>
    </div>
    <div class="stat-card stat-card--success">
        <div class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 11l-3 3-2-2"/></svg>
        </div>
        <div class="label">Bugun ishga kelganlar</div>
        <div class="value">{{ $todayEntries }}</div>
    </div>
    <div class="stat-card stat-card--warning">
        <div class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
        </div>
        <div class="label">Kech kelganlar</div>
        <div class="value">{{ $todayLateCount }}</div>
    </div>
    <div class="stat-card stat-card--muted">
        <div class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        </div>
        <div class="label">Bugungi ish haqi (soatbay)</div>
        @php
            $rawSalary = (float) ($todayTotalSalary ?? 0);
            $roundedSalary = $rawSalary > 0 ? ceil($rawSalary / 1000) * 1000 : 0;
        @endphp
        <div class="value">{{ number_format($roundedSalary, 0, '', ' ') }} <span style="font-size:0.85rem;font-weight:700;color:var(--muted);">so'm</span></div>
    </div>
</div>

<div class="card">
    <h2>Bugungi davomat</h2>
    <div class="table-responsive table-responsive--wide">
    <table>
        <thead>
            <tr>
                <th>Hodim</th>
                <th>Kirgan vaqti</th>
                <th>Chiqgan vaqti</th>
                <th>Kechikish</th>
                <th>Ishlagan vaqt</th>
                <th>Qo'shimcha ishlagan vaqt</th>
                <th>Ish haqi</th>
            </tr>
        </thead>
        <tbody id="dashboard-attendance-tbody">
            @include('partials.dashboard_attendance_tbody', ['todayRows' => $todayRows, 'today' => $today])
        </tbody>
    </table>
    </div>
</div>
@endsection
