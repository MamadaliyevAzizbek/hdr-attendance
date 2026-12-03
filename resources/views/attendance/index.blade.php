@extends('layouts.app')

@section('title', 'Davomat')

@section('content')
<h1 class="page-title">Davomat</h1>
<p class="page-subtitle">Hodim va sana bo‘yicha ko‘rish</p>

<form method="get" class="card" style="margin-bottom: 20px;">
    <div class="flex" style="gap: 12px; flex-wrap: wrap; align-items: flex-end;">
        <div class="form-group" style="margin: 0; min-width: 200px;">
            <label>Hodim</label>
            <select name="employee_id">
                <option value="">Barcha hodimlar</option>
                @foreach($employees as $e)
                    <option value="{{ $e->id }}" {{ (string) request('employee_id') === (string) $e->id ? 'selected' : '' }}>
                        {{ $e->full_name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="form-group" style="margin: 0;">
            <label>Sana</label>
            <input type="date" name="date" value="{{ $date ?? '' }}">
        </div>
        <button type="submit" class="btn btn-primary">Ko‘rsatish</button>
        <a href="{{ route('attendance.index', ['date' => now()->toDateString()]) }}" class="btn btn-secondary">Bugun</a>
        <a href="{{ route('attendance.index') }}" class="btn btn-secondary">Tozalash</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>Hodim</th>
                <th>Vaqt</th>
                <th>Tur</th>
                <th>Eshik</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
            <tr>
                <td>{{ $log->employee->full_name ?? '-' }} <span style="color: var(--muted);">({{ $log->employee->employee_code ?? '' }})</span></td>
                <td>{{ $log->event_time->format('d.m.Y H:i:s') }}</td>
                <td>@if($log->event_type === 'entry')<span class="badge badge-success">Kirish</span>@else<span class="badge badge-info">Chiqish</span>@endif</td>
                <td>{{ $log->door_name ?? '-' }}</td>
            </tr>
            @empty
            <tr><td colspan="4" style="color: var(--muted);">Yozuv topilmadi</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
    <div class="pagination">{{ $logs->withQueryString()->links() }}</div>
</div>
@endsection
