@extends('layouts.app')
@section('title', $item ? 'Sửa bộ sưu tập' : 'Tạo bộ sưu tập')
@section('content')
<h1 class="h3 mb-3">{{ $item ? 'Sửa bộ sưu tập' : 'Tạo bộ sưu tập' }}</h1>
<div class="card" style="max-width:640px"><div class="card-body p-4">
<form method="POST" action="{{ $item ? route('collections.update',$item) : route('collections.store') }}">
  @csrf @if($item) @method('PUT') @endif
  <div class="mb-3"><label class="form-label">Tên</label>
    <input name="name" value="{{ old('name',$item?->name) }}" maxlength="150" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Mô tả (tối đa 500 ký tự)</label>
    <textarea name="description" rows="3" maxlength="500" class="form-control">{{ old('description',$item?->description) }}</textarea></div>
  <div class="mb-3"><label class="form-label d-block">Chế độ</label>
    @php $vis = old('visibility', $item?->visibility ?? 'private'); @endphp
    <div class="form-check"><input class="form-check-input" type="radio" name="visibility" id="v1" value="private" @checked($vis==='private')><label class="form-check-label" for="v1">Riêng tư (chỉ mình bạn xem)</label></div>
    <div class="form-check"><input class="form-check-input" type="radio" name="visibility" id="v2" value="public" @checked($vis==='public')><label class="form-check-label" for="v2">Công khai (ai có link cũng xem được)</label></div>
  </div>
  <button class="btn btn-primary rounded-pill px-4">Lưu</button>
  <a class="btn btn-link" href="{{ $item ? route('collections.show',$item) : route('collections.index') }}">Hủy</a>
</form></div></div>
@endsection
