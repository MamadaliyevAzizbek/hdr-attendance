@extends('layouts.app')

@section('title', 'Ish jadvali qo\'shish')

@section('content')
<h1 class="page-title">Ish jadvali qo'shish</h1>
<p class="page-subtitle">Ish vaqti va qaysi hafta kunlari ish kuni ekanini tanlang (dam olish kunlarini chiqarib tashlashingiz mumkin)</p>

<div class="card" style="max-width: 520px;">
    <form action="{{ route('work-schedules.store') }}" method="post">
        @csrf
        <div class="form-group">
            <label>Jadval nomi *</label>
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Masalan: Standart 8-18">
            @error('name')<div style="color: var(--danger); font-size: 0.85rem;">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label>Ish boshlanishi *</label>
            <input type="time" name="work_start_time" value="{{ old('work_start_time', '08:00') }}" required>
        </div>
        <div class="form-group">
            <label>Ish tugashi *</label>
            <input type="time" name="work_end_time" value="{{ old('work_end_time', '18:00') }}" required>
        </div>
        <div class="form-group">
            <label>Tushlik (abed) — boshlanishi</label>
            <input type="time" name="lunch_break_start" value="{{ old('lunch_break_start') }}">
        </div>
        <div class="form-group">
            <label>Tushlik (abed) — tugashi</label>
            <input type="time" name="lunch_break_end" value="{{ old('lunch_break_end') }}">
            <p style="color: var(--muted); font-size: 0.85rem; margin-top: 8px;">Ikkalasini ham to'ldirsangiz, shu vaqt oralig'i soatbay maoshdan chiqariladi. Bo'sh qoldiring — abed hisoblanmaydi.</p>
        </div>
        <div class="form-group">
            <label>Kechikish kechirimi (daqiqa) *</label>
            <input type="number" name="late_grace_minutes" value="{{ old('late_grace_minutes', 10) }}" min="0" max="120" required>
            <p style="color: var(--muted); font-size: 0.85rem; margin-top: 8px;">Masalan 10: kirishda 08:00–08:10 oralig‘i 08:00 deb yoziladi; chiqishda 18:00–18:10 oralig‘i 18:00 deb yoziladi (qo‘shimcha ish yo‘q). 18:11 dan boshlab chiqish haqiqiy vaqtda qoladi va ish tugashidan keyingi butun vaqt (shu jumladan dastlabki 10 daqiqa) qimmat stavkada hisoblanadi. Chiqmagan hodim uchun ham shu qoida amal qiladi.</p>
            @error('late_grace_minutes')<div style="color: var(--danger); font-size: 0.85rem;">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label>Ish kunlari (dam olish kunlarini olib tashlang)</label>
            <div style="display: flex; flex-wrap: wrap; gap: 10px 16px; margin-top: 8px;">
                @foreach(\App\Models\WorkSchedule::DAY_NAMES as $num => $dayName)
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="checkbox" name="work_days[]" value="{{ $num }}" {{ in_array($num, old('work_days', [1,2,3,4,5])) ? 'checked' : '' }}>
                        {{ $dayName }}
                    </label>
                @endforeach
            </div>
            <p style="color: var(--muted); font-size: 0.85rem; margin-top: 8px;">Tanlanmagan kunlar dam olish hisoblanadi.</p>
        </div>
        <div class="flex">
            <button type="submit" class="btn btn-primary">Saqlash</button>
            <a href="{{ route('work-schedules.index') }}" class="btn btn-secondary">Bekor qilish</a>
        </div>
    </form>
</div>
@endsection
