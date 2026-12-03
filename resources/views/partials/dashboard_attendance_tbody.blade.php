@forelse($todayRows as $row)
<tr>
    <td>
        {{ $row['employee']->full_name }}
        @if(($row['visit_index'] ?? 1) > 1)
            <span class="badge badge-warning" style="margin-left: 8px;">{{ $row['visit_index'] }}-bor</span>
        @endif
    </td>
    <td style="color: #0d7d3d; font-weight: 600;">
        {{ $row['entry_time']->isSameDay($today) ? $row['entry_time']->format('H:i') : $row['entry_time']->format('d.m H:i') }}
        @if(!empty($row['open_overnight']))
            <span class="badge badge-warning" style="margin-left: 6px; font-weight: 500;">Ochiq</span>
        @endif
    </td>
    <td style="color: #b8860b; font-weight: 600;">{{ $row['exit_time'] ? $row['exit_time']->format('H:i') : '—' }}</td>
    <td style="color: #c0392b; font-weight: 600;">
        @if($row['late_minutes'] > 0)
            @if($row['late_minutes'] >= 60)
                {{ intdiv($row['late_minutes'], 60) }} soat {{ $row['late_minutes'] % 60 }} daq
            @else
                {{ $row['late_minutes'] }} daq
            @endif
        @else
            —
        @endif
    </td>
    <td>
        @if(($row['worked_minutes'] ?? 0) > 0)
            @if($row['worked_minutes'] >= 60)
                {{ intdiv($row['worked_minutes'], 60) }} soat {{ $row['worked_minutes'] % 60 }} daq
            @else
                {{ $row['worked_minutes'] }} daq
            @endif
        @else
            —
        @endif
    </td>
    <td>
        @if(($row['visit_index'] ?? 1) > 1)
            —
        @elseif($row['overtime_minutes'] > 0)
            @if($row['overtime_minutes'] >= 60)
                {{ intdiv($row['overtime_minutes'], 60) }} soat {{ $row['overtime_minutes'] % 60 }} daq
            @else
                {{ $row['overtime_minutes'] }} daq
            @endif
        @else
            —
        @endif
    </td>
    <td>
        @php
            $rs = (float)($row['row_salary'] ?? 0);
            $rsRounded = $rs > 0 ? (int) ceil($rs / 1000) * 1000 : 0;
        @endphp
        @if($rsRounded > 0)
            {{ number_format($rsRounded, 0, '', ' ') }} so'm
        @else
            —
        @endif
    </td>
</tr>
@empty
<tr><td colspan="7" style="color: var(--muted);">Bugun davomat yozuvi yo'q</td></tr>
@endforelse
