@extends('layouts.app')

@section('title', 'Kamera davomat')

@section('content')
<h1 class="page-title">Telefon kamerasi bilan davomat</h1>
<p class="page-subtitle">Hodim yuzini tanib, kirish yoki chiqish vaqtini yozadi (terminal shart emas).</p>

<div class="card" style="margin-bottom: 20px;">
    <p style="margin: 0; color: var(--text-secondary);">
        Yuz bilan ro‘yxatdan o‘tgan faol hodimlar: <strong>{{ $withFace }}</strong>.
        @if($withFace === 0)
            <span style="color: var(--warning);"> Avval har bir hodim uchun «Hodimlar» → tahrirlash sahifasida yuzni saqlang.</span>
        @endif
    </p>
</div>

@include('partials.face_camera_tool', [
    'identifyUrl' => route('attendance.face.identify'),
    'recordUrl' => route('attendance.face.record'),
    'mode' => 'checkin',
])
@endsection
