@extends('layouts.app')

@section('title', 'Hodimlar')

@section('content')
<style>
    .emp-filter {
        margin-bottom: 16px;
        padding: 14px 16px;
    }
    .emp-filter__row {
        display: grid;
        grid-template-columns: minmax(220px, 1.6fr) minmax(140px, 0.7fr);
        gap: 12px;
        align-items: end;
    }
    .emp-filter .form-group { margin: 0; }
    .emp-filter .form-group label {
        display: block;
        margin-bottom: 6px;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--text-secondary);
    }
    .emp-filter .form-group input,
    .emp-filter .form-group select {
        width: 100%;
        min-height: 42px;
        padding: 8px 12px;
    }
    .emp-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: flex-end;
        align-items: center;
    }
    .emp-actions form { margin: 0; }
    .emp-actions .btn {
        padding: 8px 14px;
        font-size: 0.9rem;
        min-height: 38px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .emp-meta {
        color: var(--muted);
        font-size: 0.82rem;
        margin-top: 2px;
    }
    @media (max-width: 640px) {
        .emp-filter__row { grid-template-columns: 1fr; }
        .emp-actions { justify-content: stretch; }
        .emp-actions .btn { flex: 1; justify-content: center; }
    }
</style>

<div class="flex" style="justify-content: space-between; align-items: flex-start; margin-bottom: 16px; flex-wrap: wrap; gap: 12px;">
    <div>
        <h1 class="page-title" style="margin-bottom: 4px;">Hodimlar</h1>
        <p class="page-subtitle" style="margin: 0;">{{ $employees->total() }} ta hodim</p>
    </div>
    <a href="{{ route('employees.create') }}" class="btn btn-primary">Hodim qo‘shish</a>
</div>

<form method="get" class="card emp-filter" id="employees-filter">
    <div class="emp-filter__row">
        <div class="form-group">
            <label>Qidiruv</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Ism, kod yoki bo‘lim..." autocomplete="off">
        </div>
        <div class="form-group">
            <label>Holat</label>
            <select name="active" onchange="this.form.submit()">
                <option value="" {{ request('active') === null || request('active') === '' ? 'selected' : '' }}>Barchasi</option>
                <option value="1" {{ request('active') === '1' ? 'selected' : '' }}>Faol</option>
                <option value="0" {{ (string) request('active') === '0' ? 'selected' : '' }}>Nofaol</option>
            </select>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive table-responsive--wide">
    <table>
        <thead>
            <tr>
                <th>Hodim</th>
                <th>Bo‘lim / lavozim</th>
                <th>Ish jadvali</th>
                <th>To‘lov</th>
                <th>Holat</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($employees as $emp)
            <tr>
                <td>
                    <a href="{{ route('employees.show', $emp) }}" style="font-weight: 600;">{{ $emp->full_name }}</a>
                </td>
                <td>
                    {{ $emp->department ?: '—' }}
                    <div class="emp-meta">{{ $emp->position ?: '—' }}</div>
                </td>
                <td>
                    @if($emp->workSchedule)
                        {{ $emp->workSchedule->name }}
                        <div class="emp-meta">
                            {{ \Carbon\Carbon::parse($emp->workSchedule->work_start_time)->format('H:i') }}
                            –
                            {{ \Carbon\Carbon::parse($emp->workSchedule->work_end_time)->format('H:i') }}
                        </div>
                    @else
                        —
                        <div class="emp-meta">08:00 – 18:00</div>
                    @endif
                </td>
                <td>{{ \App\Models\Employee::PAY_TYPES[$emp->pay_type ?? 'monthly'] ?? '—' }}</td>
                <td>
                    @if($emp->is_active)
                        <span class="badge badge-success">Faol</span>
                    @else
                        <span class="badge badge-warning">Nofaol</span>
                    @endif
                </td>
                <td>
                    <div class="emp-actions">
                        <a href="{{ route('employees.show', $emp) }}" class="btn btn-secondary">Ko‘rish</a>
                        <a href="{{ route('employees.edit', $emp) }}" class="btn btn-secondary">Tahrirlash</a>
                        <form action="{{ route('employees.destroy', $emp) }}" method="post" onsubmit="return confirm('O\'chirilsinmi?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">O‘chirish</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" style="color: var(--muted);">Hodim topilmadi</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    </div>
    @if($employees->hasPages())
    <div class="pagination">
        {{ $employees->withQueryString()->links() }}
    </div>
    @endif
</div>

<script>
(function () {
    var form = document.getElementById('employees-filter');
    if (!form) return;
    var input = form.querySelector('input[name="search"]');
    if (!input) return;
    var timer = null;
    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { form.submit(); }, 400);
    });
})();
</script>
@endsection
