@extends('layouts.app')
@section('title', $item ? 'Sửa môn học chung' : 'Thêm môn học chung')
@section('content')
<h1 class="h3 mb-3">{{ $item ? 'Sửa môn học chung' : 'Thêm môn học chung' }}</h1>
<div class="card" style="max-width:640px"><div class="card-body p-4">
<form method="POST" action="{{ $item ? route('admin.subjects.update',$item) : route('admin.subjects.store') }}">
  @csrf @if($item) @method('PUT') @endif
  <div class="mb-3"><label class="form-label">Tên môn</label>
    <input name="name" value="{{ old('name',$item?->name) }}" maxlength="150" class="form-control @error('name') is-invalid @enderror" required>
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <button class="btn btn-primary rounded-pill px-4">Lưu</button>
  <a class="btn btn-link" href="{{ route('admin.subjects.index') }}">Hủy</a>
</form></div></div>
@endsection
