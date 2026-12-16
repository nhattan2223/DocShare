@extends('layouts.app')
@section('title', 'Bộ sưu tập của tôi')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Bộ sưu tập của tôi</h1>
  <a class="btn btn-primary rounded-pill" href="{{ route('collections.create') }}"><i class="bi bi-plus-lg me-1"></i>Tạo bộ sưu tập</a>
</div>
<div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-3">
  @forelse ($items as $c)
  <div class="col">
    <x-collection-card :collection="$c" :url="route('collections.show', $c)" :count="$c->documents_count" />
  </div>
  @empty
  <div class="col-12 text-body-secondary">Bạn chưa có bộ sưu tập nào.</div>
  @endforelse
</div>
@endsection
