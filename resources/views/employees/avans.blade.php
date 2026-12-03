@extends('layouts.app')

@section('title', 'Avans – ' . $employee->full_name)

@section('content')
<h1 class="page-title">Avans</h1>
<p class="page-subtitle">{{ $employee->full_name }} — avans summasi (so'm)</p>

<div class="card" style="max-width: 560px;">
    <form action="{{ route('employees.avans.update', $employee) }}" method="post" class="form-sum-form">
        @csrf
        @method('PUT')
        <div class="form-group">
            <label>Summa (so'm)</label>
            <input type="text" name="avans_sum" class="input-sum" data-format-sum value="{{ old('avans_sum', $employee->avans_sum ? number_format($employee->avans_sum, 0, '', ' ') : '') }}" placeholder="1 111 111" inputmode="numeric" autocomplete="off">
            @error('avans_sum')<div class="alert alert-danger" style="margin-top: 8px;">{{ $message }}</div>@enderror
        </div>
        <div class="flex" style="gap: 8px;">
            <button type="submit" class="btn btn-primary">Saqlash</button>
            <a href="{{ route('employees.show', $employee) }}" class="btn btn-secondary">Bekor qilish</a>
        </div>
    </form>
</div>
@endsection
