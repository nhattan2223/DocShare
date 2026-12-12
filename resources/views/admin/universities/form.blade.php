@extends('layouts.app')
@section('title', $item ? 'Sửa trường' : 'Thêm trường')
@section('content')
<h1 class="h3 mb-3">{{ $item ? 'Sửa trường' : 'Thêm trường' }}</h1>
<div class="card" style="max-width:640px"><div class="card-body p-4">
<form method="POST" action="{{ $item ? route('admin.universities.update',$item) : route('admin.universities.store') }}">
  @csrf @if($item) @method('PUT') @endif
  <div class="mb-3"><label class="form-label">Tên trường</label>
    <input name="name" value="{{ old('name',$item?->name) }}" maxlength="191" class="form-control @error('name') is-invalid @enderror" required>
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="mb-3"><label class="form-label">Tên viết tắt (không bắt buộc)</label>
    <input name="short_name" value="{{ old('short_name',$item?->short_name) }}" maxlength="30" class="form-control @error('short_name') is-invalid @enderror">
    @error('short_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <button class="btn btn-primary rounded-pill px-4">Lưu</button>
  <a class="btn btn-link" href="{{ route('admin.universities.index') }}">Hủy</a>
</form></div></div>
@endsection
