@extends('layouts.app')

@section('title', 'Ish jadvali')

@section('content')
<div class="flex" style="justify-content: space-between; align-items: flex-start; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
    <div>
        <h1 class="page-title">Ish jadvali</h1>
        <p class="page-subtitle">Ish vaqtlari va hafta kunlari bo'yicha jadvalar</p>
    </div>
    <a href="{{ route('work-schedules.create') }}" class="btn btn-primary">Jadval qo'shish</a>
</div>

<div class="card">
    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>Nomi</th>
                <th>Ish vaqti</th>
                <th>Abed</th>
                <th>Kechirim</th>
                <th>Ish kunlari</th>
                <th>Hodimlar</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($schedules as $s)
            <tr>
                <td>{{ $s->name }}</td>
                <td>{{ \Carbon\Carbon::parse($s->work_start_time)->format('H:i') }} – {{ \Carbon\Carbon::parse($s->work_end_time)->format('H:i') }}</td>
                <td>
                    @if($s->lunch_break_start && $s->lunch_break_end)
                        {{ \Carbon\Carbon::parse($s->lunch_break_start)->format('H:i') }} – {{ \Carbon\Carbon::parse($s->lunch_break_end)->format('H:i') }}
                    @else
                        —
                    @endif
                </td>
                <td>{{ (int) ($s->late_grace_minutes ?? 10) }} daq</td>
                <td>
                    @php $days = $s->work_days ?? [1,2,3,4,5]; @endphp
                    @foreach($days as $d)
                        <span class="badge badge-info" style="margin-right: 4px;">{{ \App\Models\WorkSchedule::DAY_NAMES[$d] ?? $d }}</span>
                    @endforeach
                </td>
                <td>{{ $s->employees_count }}</td>
                <td class="flex" style="gap: 8px;">
                    <a href="{{ route('work-schedules.edit', $s) }}" class="btn btn-secondary">Tahrirlash</a>
                    <form action="{{ route('work-schedules.destroy', $s) }}" method="post" onsubmit="return confirm('O\'chirilsinmi?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">O'chirish</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" style="color: var(--muted);">Ish jadvali yo'q. &quot;Jadval qo'shish&quot; orqali qo'shing.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
