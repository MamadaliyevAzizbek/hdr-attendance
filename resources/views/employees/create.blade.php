@extends('layouts.app')

@section('title', 'Hodim qo\'shish')

@section('content')
<h1 class="page-title">Hodim qo'shish</h1>
<p class="page-subtitle">Asosiy ma’lumot va yuz rasmi</p>

<form action="{{ route('employees.store') }}" method="post" id="employee-create-form">
    @csrf
    <div class="card emp-form-card">
        <div class="form-group">
            <label>F.I.O *</label>
            <input type="text" name="full_name" value="{{ old('full_name') }}" required autocomplete="name">
            @error('full_name')<div class="field-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label>Ish jadvali *</label>
            <select name="work_schedule_id" required>
                <option value="">— Tanlang —</option>
                @foreach($workSchedules as $ws)
                    <option value="{{ $ws->id }}" {{ (string) old('work_schedule_id') === (string) $ws->id ? 'selected' : '' }}>
                        {{ $ws->name }} ({{ \Carbon\Carbon::parse($ws->work_start_time)->format('H:i') }}–{{ \Carbon\Carbon::parse($ws->work_end_time)->format('H:i') }})
                    </option>
                @endforeach
            </select>
            @error('work_schedule_id')<div class="field-error">{{ $message }}</div>@enderror
        </div>

        <div class="emp-form-grid">
            <div class="form-group">
                <label>To‘lov turi *</label>
                <select name="pay_type" id="pay-type" required>
                    @foreach(\App\Models\Employee::PAY_TYPES as $key => $label)
                        <option value="{{ $key }}" {{ old('pay_type', 'hourly') == $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" id="hourly-rate-group">
                <label>Soatbay stavka (so'm)</label>
                <input type="text" name="hourly_rate" class="input-sum" data-format-sum value="{{ old('hourly_rate') ? number_format((float) str_replace(' ', '', old('hourly_rate')), 0, '', ' ') : '' }}" placeholder="50 000" inputmode="numeric" autocomplete="off">
            </div>
        </div>

        <div class="form-group" id="second-visit-rate-group">
            <label>Qimmat stavka (so'm)</label>
            <input type="text" name="second_visit_hourly_rate" class="input-sum" data-format-sum value="{{ old('second_visit_hourly_rate') ? number_format((float) str_replace(' ', '', old('second_visit_hourly_rate')), 0, '', ' ') : '' }}" placeholder="Ish tugagach" inputmode="numeric" autocomplete="off">
        </div>

        <div class="emp-form-divider"></div>

        @include('partials.face_photo_field', ['required' => true, 'compact' => true])

        <input type="hidden" name="is_active" value="1">
        <input type="hidden" name="card_no" value="">
        <input type="hidden" name="department" value="">
        <input type="hidden" name="position" value="">

        <div class="flex" style="margin-top: 8px;">
            <button type="submit" class="btn btn-primary">Saqlash</button>
            <a href="{{ route('employees.index') }}" class="btn btn-secondary">Bekor qilish</a>
        </div>
    </div>
</form>
@endsection

@push('styles')
<style>
.emp-form-card {
    max-width: 560px;
}
.emp-form-card .form-group input,
.emp-form-card .form-group select,
.emp-form-card .form-group textarea {
    max-width: 100%;
}
.emp-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 16px;
}
.emp-form-divider {
    height: 1px;
    background: var(--border);
    margin: 8px 0 18px;
}
.field-error {
    color: var(--danger);
    font-size: 0.85rem;
    margin-top: 4px;
}
@media (max-width: 640px) {
    .emp-form-grid { grid-template-columns: 1fr; }
}
</style>
@endpush

@push('scripts')
<script>
(function() {
    var pay = document.getElementById('pay-type');
    var hourly = document.getElementById('hourly-rate-group');
    var premium = document.getElementById('second-visit-rate-group');
    function sync() {
        var isHourly = pay && pay.value === 'hourly';
        if (hourly) hourly.style.display = isHourly ? '' : 'none';
        if (premium) premium.style.display = isHourly ? '' : 'none';
    }
    if (pay) {
        pay.addEventListener('change', sync);
        sync();
    }
})();
</script>
@endpush
