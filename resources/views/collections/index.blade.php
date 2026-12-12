@extends('layouts.app')
@section('title', 'Bộ sưu tập của tôi')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Bộ sưu tập của tôi</h1>
  <a class="btn btn-primary rounded-pill" href="{{ route('collections.create') }}"><i class="bi bi-plus-lg me-1"></i>Tạo bộ sưu tập</a>
</div>
<div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-3">
  @forelse ($items as $c)
  <div class="col"><div class="card h-100"><div class="card-body">
    <div class="d-flex justify-content-between gap-2">
      <a href="{{ route('collections.show', $c) }}" class="h5 fw-bold text-decoration-none">{{ $c->name }}</a>
      <span class="badge {{ $c->visibility==='public' ? 'text-bg-success' : 'text-bg-secondary' }} align-self-start">{{ $c->visibility==='public' ? 'Công khai' : 'Riêng tư' }}</span>
    </div>
    @if ($c->description)<p class="text-body-secondary small mb-2">{{ $c->description }}</p>@endif
    <div class="small text-body-secondary"><i class="bi bi-files me-1"></i>{{ $c->documents_count }} tài liệu</div>
  </div></div></div>
  @empty
  <div class="col-12 text-body-secondary">Bạn chưa có bộ sưu tập nào.</div>
  @endforelse
</div>
@endsection
