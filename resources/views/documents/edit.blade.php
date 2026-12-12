@extends('layouts.app')
@section('title', 'Sửa tài liệu')
@section('content')
<h1 class="h3 mb-3">Sửa tài liệu</h1>
<div class="card" style="max-width:760px"><div class="card-body p-4">
<form method="POST" action="{{ route('documents.update', $doc) }}">@csrf @method('PUT')
  <div class="mb-3"><label class="form-label">Tiêu đề</label>
    <input name="title" value="{{ old('title', $doc->title) }}" maxlength="255" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Mô tả (tối đa 2.000 ký tự)</label>
    <textarea name="description" rows="4" maxlength="2000" class="form-control">{{ old('description', $doc->description) }}</textarea></div>
  <button class="btn btn-primary rounded-pill px-4">Lưu</button>
  <a class="btn btn-link" href="{{ route('documents.mine') }}">Hủy</a>
</form></div></div>
@endsection
