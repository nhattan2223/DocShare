@extends('layouts.app')
@section('title', $item ? 'Sửa học phần' : 'Thêm học phần')
@section('content')
<h1 class="h3 mb-3">{{ $item ? 'Sửa học phần' : 'Thêm học phần' }}</h1>
<div class="card" style="max-width:640px"><div class="card-body p-4">
<form method="POST" action="{{ $item ? route('admin.courses.update',$item) : route('admin.courses.store') }}">
  @csrf @if($item) @method('PUT') @endif
  <div class="mb-3"><label class="form-label">Trường</label>
    <select name="university_id" class="form-select @error('university_id') is-invalid @enderror" required>
      <option value="">-- Chọn trường --</option>
      @foreach ($universities as $u)
        <option value="{{ $u->id }}" @selected(old('university_id',$item?->university_id)==$u->id)>{{ $u->name }}{{ $u->status==='inactive' ? ' (ngừng hoạt động)' : '' }}</option>
      @endforeach</select>
    @error('university_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="mb-3"><label class="form-label">Môn học chung</label>
    <select name="subject_id" class="form-select @error('subject_id') is-invalid @enderror" required>
      <option value="">-- Chọn môn chung --</option>
      @foreach ($subjects as $s)<option value="{{ $s->id }}" @selected(old('subject_id',$item?->subject_id)==$s->id)>{{ $s->name }}</option>@endforeach</select>
    @error('subject_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="mb-3"><label class="form-label">Mã học phần (không bắt buộc)</label>
    <input name="code" value="{{ old('code',$item?->code) }}" maxlength="30" class="form-control @error('code') is-invalid @enderror">
    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="mb-3"><label class="form-label">Tên học phần</label>
    <input name="name" value="{{ old('name',$item?->name) }}" maxlength="191" class="form-control @error('name') is-invalid @enderror" required>
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <button class="btn btn-primary rounded-pill px-4">Lưu</button>
  <a class="btn btn-link" href="{{ route('admin.courses.index') }}">Hủy</a>
</form></div></div>
@endsection
