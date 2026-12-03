@extends('layouts.app')

@section('title', 'Hisobot')

@section('content')
@include('partials.date_range_picker_assets', ['rfColumns' => 'minmax(280px, 1.4fr) minmax(200px, 1fr)'])

<div style="margin-bottom: 16px;">
    <h1 class="page-title" style="margin-bottom: 4px;">Hisobot</h1>
    <p class="page-subtitle" style="margin: 0;">Tanlangan oralikdagi hodimlarning umumiy hisoboti</p>
</div>

<form method="get" class="card rf" id="report-filter-form">
    <div class="rf-row">
        @include('partials.date_range_field')
        <div class="form-group">
            <label>Hodim</label>
            <select name="employee_id" id="employee_id" onchange="this.form.submit()">
                <option value="">Barcha hodimlar</option>
                @foreach($employees as $e)
                    <option value="{{ $e->id }}" {{ (string) ($employeeId ?? '') === (string) $e->id ? 'selected' : '' }}>
                        {{ $e->full_name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</form>

@include('partials.period_report_table', [
    'periodTotals' => $periodTotals,
    'periodLabel' => $periodLabel,
    'title' => 'Umumiy hisobot',
])

@include('partials.date_range_picker_script', ['formId' => 'report-filter-form'])
@endsection
