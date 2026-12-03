@extends('layouts.app')

@section('title', 'Hodimni tahrirlash')

@section('content')
<h1 class="page-title">Hodimni tahrirlash</h1>
<p class="page-subtitle">{{ $employee->full_name }}</p>

<form action="{{ route('employees.update', $employee) }}" method="post">
    @csrf
    @method('PUT')
    <div class="card" style="max-width: 500px;">
        <div class="form-group">
            <label>F.I.O *</label>
            <input type="text" name="full_name" value="{{ old('full_name', $employee->full_name) }}" required>
            @error('full_name')<div style="color: var(--danger); font-size: 0.85rem;">{{ $message }}</div>@enderror
        </div>
        <div class="form-group">
            <label>Karta raqami</label>
            <input type="text" name="card_no" value="{{ old('card_no', $employee->card_no) }}">
        </div>
        <div class="form-group">
            <label>Bo'lim</label>
            <input type="text" name="department" value="{{ old('department', $employee->department) }}">
        </div>
        <div class="form-group">
            <label>Lavozim</label>
            <input type="text" name="position" value="{{ old('position', $employee->position) }}">
        </div>
        <div class="form-group">
            <label>To'lov turi *</label>
            <select name="pay_type" required>
                @foreach(\App\Models\Employee::PAY_TYPES as $key => $label)
                    <option value="{{ $key }}" {{ old('pay_type', $employee->pay_type ?? 'monthly') == $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Soatbay stavka (so'm)</label>
            <input type="text" name="hourly_rate" class="input-sum" data-format-sum value="{{ old('hourly_rate', $employee->hourly_rate ? number_format($employee->hourly_rate, 0, '', ' ') : '') }}" placeholder="1 111 111" inputmode="numeric" autocomplete="off">
        </div>
        <div class="form-group">
            <label>Ish tugagandan keyin (qimmat) soatbay narx (so'm)</label>
            <input type="text" name="second_visit_hourly_rate" class="input-sum" data-format-sum value="{{ old('second_visit_hourly_rate', $employee->second_visit_hourly_rate ? number_format($employee->second_visit_hourly_rate, 0, '', ' ') : '') }}" placeholder="Jadvaldagi tugash vaqtidan keyin kirishlar" inputmode="numeric" autocomplete="off">
            <p style="color: var(--muted); font-size: 0.85rem; margin-top: 4px;">Kiritilsa: ish tugagach <strong>birinchi 10 daqiqa</strong> (tushlikdan keyingi haqiqiy ish) hali ham oddiy stavkada; <strong>10 dan ortiq</strong> bo‘lsa, tugashdan keyingi <strong>barcha</strong> daqiqalar (shu 10 daqiqa ham) shu qimmat narxda hisoblanadi.</p>
        </div>
        <div class="form-group">
            <label>Ish jadvali</label>
            <select name="work_schedule_id">
                <option value="">— Tanlang —</option>
                @foreach($workSchedules as $ws)
                    <option value="{{ $ws->id }}" {{ old('work_schedule_id', $employee->work_schedule_id) == $ws->id ? 'selected' : '' }}>
                        {{ $ws->name }} ({{ \Carbon\Carbon::parse($ws->work_start_time)->format('H:i') }} – {{ \Carbon\Carbon::parse($ws->work_end_time)->format('H:i') }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="is_active" value="1" {{ old('is_active', $employee->is_active) ? 'checked' : '' }}> Faol</label>
        </div>
    </div>

    <div class="card" style="max-width: 500px;">
        <p style="color: var(--muted); font-size: 0.9rem; margin-top: 0;">
            Hozirgi holat:
            @if($employee->face_embedding)
                <span class="badge badge-success">Yuz bazada bor</span>
            @else
                <span class="badge badge-warning">Yuz yo'q</span>
            @endif
            — yangi rasm tanlasangiz, yuz yangilanadi.
        </p>
        @include('partials.face_photo_field', ['required' => false])
        <div class="flex">
            <button type="submit" class="btn btn-primary">Saqlash</button>
            <a href="{{ route('employees.index') }}" class="btn btn-secondary">Bekor qilish</a>
        </div>
    </div>
</form>

@if($employee->face_embedding)
<div class="card" style="max-width: 500px; margin-top: 20px;">
    <h2 style="margin-top: 0;">Yuzni butunlay olib tashlash</h2>
    <p style="color: var(--muted); font-size: 0.9rem;">Kamera davomati ishlamay qoladi, qayta rasm yuklang.</p>
    <button type="button" class="btn btn-secondary" id="face-clear-btn">Yuz maʼlumotini o‘chirish</button>
    <span id="face-clear-status" style="margin-left: 12px; font-size: 0.9rem; color: var(--muted);"></span>
</div>
@push('scripts')
<script>
(function() {
    var btn = document.getElementById('face-clear-btn');
    if (!btn) return;
    btn.addEventListener('click', function() {
        var st = document.getElementById('face-clear-status');
        fetch('{{ route('employees.face.destroy', $employee) }}', {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        }).then(function(r) { return r.json(); }).then(function(d) {
            st.textContent = d.message || '';
            st.style.color = d.ok ? 'var(--success)' : 'var(--danger)';
            if (d.ok) setTimeout(function() { location.reload(); }, 800);
        }).catch(function() { st.textContent = 'Xato'; st.style.color = 'var(--danger)'; });
    });
})();
</script>
@endpush
@endif
@endsection
