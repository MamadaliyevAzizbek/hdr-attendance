@extends('layouts.app')

@section('title', 'Ish jadvalini tahrirlash')

@section('content')
<h1 class="page-title">Ish jadvalini tahrirlash</h1>
<p class="page-subtitle">{{ $schedule->name }}</p>

<div class="card" style="max-width: 520px;">
    <form action="{{ route('work-schedules.update', $schedule) }}" method="post">
        @csrf
        @method('PUT')
        <div class="form-group">
            <label>Jadval nomi *</label>
            <input type="text" name="name" value="{{ old('name', $schedule->name) }}" required>
            @error('name')<div style="color: var(--danger); font-size: 0.85rem;">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label>Ish boshlanishi *</label>
            <input type="time" name="work_start_time" value="{{ old('work_start_time', \Carbon\Carbon::parse($schedule->work_start_time)->format('H:i')) }}" required>
        </div>
        <div class="form-group">
            <label>Ish tugashi *</label>
            <input type="time" name="work_end_time" value="{{ old('work_end_time', \Carbon\Carbon::parse($schedule->work_end_time)->format('H:i')) }}" required>
        </div>
        @php
            $lunchStart = old('lunch_break_start', $schedule->lunch_break_start ? \Carbon\Carbon::parse($schedule->lunch_break_start)->format('H:i') : '');
            $lunchEnd = old('lunch_break_end', $schedule->lunch_break_end ? \Carbon\Carbon::parse($schedule->lunch_break_end)->format('H:i') : '');
        @endphp
        <div class="form-group">
            <label>Tushlik (abed) — boshlanishi</label>
            <input type="time" name="lunch_break_start" value="{{ $lunchStart }}">
        </div>
        <div class="form-group">
            <label>Tushlik (abed) — tugashi</label>
            <input type="time" name="lunch_break_end" value="{{ $lunchEnd }}">
            <p style="color: var(--muted); font-size: 0.85rem; margin-top: 8px;">Ikkalasini ham to'ldirsangiz, shu vaqt oralig'i soatbay maoshdan chiqariladi.</p>
        </div>
        <div class="form-group">
            <label>Kechikish kechirimi (daqiqa) *</label>
            <input type="number" name="late_grace_minutes" value="{{ old('late_grace_minutes', $schedule->late_grace_minutes ?? 10) }}" min="0" max="120" required>
            <p style="color: var(--muted); font-size: 0.85rem; margin-top: 8px;">Masalan 10: kirishda 08:00–08:10 oralig‘i 08:00 deb yoziladi; chiqishda 18:00–18:10 oralig‘i 18:00 deb yoziladi (qo‘shimcha ish yo‘q). 18:11 dan boshlab chiqish haqiqiy vaqtda qoladi va ish tugashidan keyingi butun vaqt (shu jumladan dastlabki 10 daqiqa) qimmat stavkada hisoblanadi. Chiqmagan hodim uchun ham shu qoida amal qiladi.</p>
            @error('late_grace_minutes')<div style="color: var(--danger); font-size: 0.85rem;">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label>Ish kunlari</label>
            <div style="display: flex; flex-wrap: wrap; gap: 10px 16px; margin-top: 8px;">
                @php $checked = old('work_days', $schedule->work_days ?? [1,2,3,4,5]); @endphp
                @foreach(\App\Models\WorkSchedule::DAY_NAMES as $num => $dayName)
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="checkbox" name="work_days[]" value="{{ $num }}" {{ in_array($num, $checked) ? 'checked' : '' }}>
                        {{ $dayName }}
                    </label>
                @endforeach
            </div>
        </div>
        <div class="flex">
            <button type="submit" class="btn btn-primary">Saqlash</button>
            <a href="{{ route('work-schedules.index') }}" class="btn btn-secondary">Bekor qilish</a>
        </div>
    </form>
</div>
@endsection
