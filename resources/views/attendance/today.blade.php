@extends('layouts.app')

@section('title', 'Bugungi davomat')

@section('content')
<h1 class="page-title">Bugungi davomat</h1>
<p class="page-subtitle">{{ $today->format('d.m.Y') }}</p>

<div class="card">
    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>Hodim</th>
                <th>Kod</th>
                <th>Vaqt</th>
                <th>Tur</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
            <tr>
                <td>{{ $log->employee->full_name ?? '-' }}</td>
                <td>{{ $log->employee->employee_code ?? '-' }}</td>
                <td>{{ $log->event_time->format('H:i:s') }}</td>
                <td>@if($log->event_type === 'entry')<span class="badge badge-success">Kirish</span>@else<span class="badge badge-info">Chiqish</span>@endif</td>
            </tr>
            @empty
            <tr><td colspan="4" style="color: var(--muted);">Bugun davomat yozuvi yo'q</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
    <div class="pagination">{{ $logs->links() }}</div>
</div>
@endsection
