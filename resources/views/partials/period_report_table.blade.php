<div class="report-head">
    <h2>{{ $title ?? 'Umumiy hisobot' }}</h2>
    <div class="report-head__meta">{{ $periodLabel }}</div>
</div>
<div class="card">
    <div class="table-responsive table-responsive--wide">
    <table>
        <thead>
            <tr>
                @if(empty($hideEmployeeColumn))
                <th>Hodim</th>
                @endif
                <th>Ish vaqti</th>
                <th>Kelgan kun</th>
                <th>Jami ishlagan</th>
                <th>Kechikish</th>
                <th>Qo‘shimcha</th>
                <th>Erta ketish</th>
                <th>Summa</th>
            </tr>
        </thead>
        <tbody>
            @forelse($periodTotals as $t)
            <tr>
                @if(empty($hideEmployeeColumn))
                <td>{{ $t['employee']->full_name }}</td>
                @endif
                <td>
                    {{ \Carbon\Carbon::parse($t['employee']->work_start_time ?? '08:00')->format('H:i') }}
                    –
                    {{ \Carbon\Carbon::parse($t['employee']->work_end_time ?? '18:00')->format('H:i') }}
                </td>
                <td>{{ $t['present_days'] }}</td>
                <td>
                    @if($t['worked_minutes'] >= 60)
                        {{ intdiv($t['worked_minutes'], 60) }} soat {{ $t['worked_minutes'] % 60 }} daq
                    @elseif($t['worked_minutes'] > 0)
                        {{ $t['worked_minutes'] }} daq
                    @else —
                    @endif
                </td>
                <td>
                    @if($t['late_count'] > 0)
                        {{ $t['late_count'] }} marta, {{ $t['late_minutes'] }} min
                    @else —
                    @endif
                </td>
                <td>
                    @if($t['overtime_minutes'] > 0)
                        @if($t['overtime_minutes'] >= 60)
                            {{ intdiv($t['overtime_minutes'], 60) }} soat {{ $t['overtime_minutes'] % 60 }} daq
                        @else
                            {{ $t['overtime_minutes'] }} daq
                        @endif
                    @else —
                    @endif
                </td>
                <td>{{ ($t['early_leave_count'] ?? 0) > 0 ? $t['early_leave_count'].' marta' : '—' }}</td>
                <td>
                    @if($t['salary'] !== null)
                        {{ number_format($t['salary'], 0, '', ' ') }} so'm
                    @else —
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="{{ !empty($hideEmployeeColumn) ? 7 : 8 }}" style="color: var(--muted);">
                    Bu oralikda hisobot yo‘q
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>
