@extends('layouts.app')

@section('title', $employee->full_name)

@section('content')
@include('partials.date_range_picker_assets', ['rfColumns' => 'minmax(280px, 1fr)'])

<style>
    .emp-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        border: 1px solid var(--border-strong);
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 16px;
        background: #fff;
    }
    .emp-tabs a {
        text-align: center;
        padding: 11px 12px;
        font-weight: 600;
        color: var(--text-secondary);
        text-decoration: none;
        background: #fff;
        border-right: 1px solid var(--border);
    }
    .emp-tabs a:last-child { border-right: 0; }
    .emp-tabs a:hover { color: var(--accent); text-decoration: none; }
    .emp-tabs a.is-active {
        background: var(--accent);
        color: #fff;
    }
    .pay-form {
        display: grid;
        grid-template-columns: minmax(140px, 1fr) minmax(140px, 0.9fr) minmax(160px, 1.1fr) minmax(160px, 1.2fr) auto;
        gap: 10px;
        align-items: end;
    }
    .pay-form .form-group { margin: 0; }
    .pay-form .form-group label {
        display: block;
        margin-bottom: 6px;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--text-secondary);
    }
    .pay-form .form-group input,
    .pay-form .form-group select {
        width: 100%;
        min-height: 42px;
        padding: 8px 12px;
    }
    @media (max-width: 900px) {
        .pay-form { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 640px) {
        .pay-form { grid-template-columns: 1fr; }
        .emp-tabs { grid-template-columns: 1fr; }
        .emp-tabs a { border-right: 0; border-bottom: 1px solid var(--border); }
        .emp-tabs a:last-child { border-bottom: 0; }
    }
</style>

<div class="flex" style="justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
    <h1 class="page-title" style="margin: 0;">{{ $employee->full_name }}</h1>
    <a href="{{ route('employees.edit', $employee) }}" class="btn btn-secondary">Tahrirlash</a>
</div>

<div class="card" style="margin-bottom: 16px;">
    <div class="table-responsive table-responsive--compact">
    <table style="max-width: 520px;">
        <tr><td style="color: var(--muted);">Kamera yuzi</td><td>@if($employee->face_embedding)<span class="badge badge-success">Ro'yxatdan o'tgan</span>@else<span class="badge badge-warning">Yo'q — tahrirlashda saqlang</span>@endif</td></tr>
        <tr><td style="color: var(--muted);">Bo'lim</td><td>{{ $employee->department ?? '-' }}</td></tr>
        <tr><td style="color: var(--muted);">Lavozim</td><td>{{ $employee->position ?? '-' }}</td></tr>
        <tr><td style="color: var(--muted);">To'lov turi</td><td>{{ \App\Models\Employee::PAY_TYPES[$employee->pay_type ?? 'monthly'] ?? '-' }}</td></tr>
        <tr><td style="color: var(--muted);">Ish jadvali</td><td>@if($employee->workSchedule){{ $employee->workSchedule->name }} ({{ \Carbon\Carbon::parse($employee->work_start_time)->format('H:i') }} – {{ \Carbon\Carbon::parse($employee->work_end_time)->format('H:i') }})@else Jadval tanlanmagan @endif</td></tr>
        @if(($employee->pay_type ?? '') === 'hourly' && $employee->hourly_rate)
            <tr><td style="color: var(--muted);">Soatbay stavka</td><td>{{ number_format($employee->hourly_rate, 0, '', ' ') }} so'm</td></tr>
        @endif
        <tr><td style="color: var(--muted);">Holat</td><td>@if($employee->is_active)<span class="badge badge-success">Faol</span>@else<span class="badge badge-warning">Nofaol</span>@endif</td></tr>
    </table>
    </div>
</div>

<div class="stats-row" style="margin-bottom: 16px;">
    <div class="stat-card">
        <div class="label">Yig‘ilgan</div>
        <div class="value">{{ number_format($earnedTotal, 0, '', ' ') }}</div>
        <div class="label" style="margin-top: 2px;">so'm</div>
    </div>
    <div class="stat-card">
        <div class="label">To‘langan</div>
        <div class="value">{{ number_format($paidTotal, 0, '', ' ') }}</div>
        <div class="label" style="margin-top: 2px;">so'm</div>
    </div>
    <div class="stat-card {{ $balance > 0 ? 'stat-card--primary' : '' }}" style="{{ $balance < 0 ? 'border-color:#fecaca; background:#fff1f2;' : '' }}">
        <div class="label" style="{{ $balance < 0 ? 'color:#b91c1c;' : '' }}">Qoldiq</div>
        <div class="value" style="{{ $balance < 0 ? 'color:#b91c1c;' : '' }}">{{ number_format($balance, 0, '', ' ') }}</div>
        <div class="label" style="margin-top: 2px;">so'm</div>
    </div>
</div>

<div class="emp-tabs">
    <a href="{{ route('employees.show', ['employee' => $employee, 'tab' => 'report', 'date_from' => $dateFrom->format('Y-m-d'), 'date_to' => $dateTo->format('Y-m-d')]) }}"
       class="{{ $tab === 'report' ? 'is-active' : '' }}">Hisobot</a>
    <a href="{{ route('employees.show', ['employee' => $employee, 'tab' => 'payments']) }}"
       class="{{ $tab === 'payments' ? 'is-active' : '' }}">To‘lovlar</a>
</div>

@if($tab === 'report')
    <form method="get" class="card rf" id="employee-report-filter">
        <input type="hidden" name="tab" value="report">
        <div class="rf-row">
            @include('partials.date_range_field')
        </div>
    </form>

    @include('partials.period_report_table', [
        'periodTotals' => $periodTotals,
        'periodLabel' => $periodLabel,
        'title' => 'Davr hisoboti',
        'hideEmployeeColumn' => true,
    ])

    @include('partials.date_range_picker_script', ['formId' => 'employee-report-filter'])
@else
    <div class="card" style="margin-bottom: 16px;">
        <h2 style="margin: 0 0 14px; font-size: 1.05rem;">To‘lov kiritish</h2>
        <form action="{{ route('employees.payments.store', $employee) }}" method="post" class="pay-form" id="payment-form">
            @csrf
            <div class="form-group">
                <label>Summa (so'm) *</label>
                <input type="text" name="amount" class="input-sum" data-format-sum value="{{ old('amount') }}" placeholder="1 000 000" inputmode="numeric" required>
                @error('amount')<div style="color: var(--danger); font-size: 0.85rem; margin-top: 4px;">{{ $message }}</div>@enderror
            </div>
            <div class="form-group">
                <label>Turi *</label>
                <select name="type" required>
                    @foreach(\App\Models\EmployeePayment::CASH_TYPES as $key => $label)
                        <option value="{{ $key }}" {{ old('type', 'payout') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Sana *</label>
                <input type="date" name="paid_at" value="{{ old('paid_at', now()->toDateString()) }}" required>
            </div>
            <div class="form-group">
                <label>Izoh</label>
                <input type="text" name="note" value="{{ old('note') }}" placeholder="Ixtiyoriy">
            </div>
            <button type="submit" class="btn btn-primary" style="min-height: 42px;">Saqlash</button>
        </form>
        <p style="color: var(--muted); font-size: 0.85rem; margin: 12px 0 0;">
            Oylik, avans yoki jarima — hammasi to‘langan summaga qo‘shiladi. Qoldiq avtomatik: Yig‘ilgan − To‘langan.
        </p>
    </div>

    <div class="card">
        <div class="report-head" style="margin-top: 0;">
            <h2>To‘lovlar tarixi</h2>
            <div class="report-head__meta">Jami: {{ number_format($paidTotal, 0, '', ' ') }} so'm</div>
        </div>
        <div class="table-responsive table-responsive--wide">
        <table>
            <thead>
                <tr>
                    <th>Sana</th>
                    <th>Turi</th>
                    <th>Summa</th>
                    <th>Izoh</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $p)
                <tr>
                    <td>{{ $p->paid_at->format('d.m.Y H:i') }}</td>
                    <td>
                        @if($p->type === 'jarima')
                            <span class="badge badge-danger">{{ $p->typeLabel() }}</span>
                        @elseif($p->type === 'avans')
                            <span class="badge badge-warning">{{ $p->typeLabel() }}</span>
                        @else
                            <span class="badge badge-success">{{ $p->typeLabel() }}</span>
                        @endif
                    </td>
                    <td>{{ number_format($p->amount, 0, '', ' ') }} so'm</td>
                    <td>{{ $p->note ?: '—' }}</td>
                    <td>
                        <form action="{{ route('employees.payments.destroy', [$employee, $p]) }}" method="post" onsubmit="return confirm('To‘lov o‘chirilsinmi?');" style="margin:0;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">O‘chirish</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" style="color: var(--muted);">Hali to‘lov yo‘q</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
        @if($payments->hasPages())
            <div class="pagination">{{ $payments->links() }}</div>
        @endif
    </div>
@endif

@endsection
