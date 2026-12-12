@extends('layouts.app')
@section('title', 'Bộ sưu tập của '.$owner->name)
@section('content')
<h1 class="h3 mb-3">Bộ sưu tập công khai của {{ $owner->name }}</h1>
<div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-3">
  @forelse ($items as $c)
  <div class="col"><a href="{{ route('collections.public', $c->share_token) }}" class="card h-100 text-decoration-none text-body"><div class="card-body">
    <div class="h5 fw-bold">{{ $c->name }}</div>
    @if ($c->description)<p class="text-body-secondary small mb-2">{{ $c->description }}</p>@endif
    <div class="small text-body-secondary"><i class="bi bi-files me-1"></i>{{ $c->approved_count }} tài liệu</div>
  </div></a></div>
  @empty
  <div class="col-12 text-body-secondary">Người dùng này chưa có bộ sưu tập công khai nào.</div>
  @endforelse
</div>
@endsection
