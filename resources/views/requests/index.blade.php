@extends('layouts.app')
@section('title', 'Yêu cầu tài liệu')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Yêu cầu tài liệu</h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-primary rounded-pill" href="{{ route('requests.mine') }}">Yêu cầu của tôi</a>
    <a class="btn btn-primary rounded-pill" href="{{ route('requests.create') }}"><i class="bi bi-plus-lg me-1"></i>Tạo yêu cầu</a>
  </div>
</div>
<form class="row g-2 mb-3" method="GET">
  <div class="col-md-6"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Tìm theo tiêu đề"></div>
  <div class="col-auto"><button class="btn btn-outline-primary">Tìm</button></div>
</form>
<div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-3">
  @forelse ($items as $r)
  <div class="col"><a href="{{ route('requests.show', $r) }}" class="card h-100 text-decoration-none text-body"><div class="card-body">
    <div class="d-flex justify-content-between gap-2">
      <div class="h6 fw-bold mb-2">{{ $r->title }}</div>
      <span class="badge text-bg-primary align-self-start text-nowrap">+{{ $r->reward_points }} điểm</span>
    </div>
    @if ($r->description)<p class="small text-body-secondary mb-2">{{ \Illuminate\Support\Str::limit($r->description, 120) }}</p>@endif
    <div class="small text-body-secondary"><i class="bi bi-person me-1"></i>{{ $r->user->name }} · <i class="bi bi-clock ms-1 me-1"></i>hết hạn {{ $r->expires_at->format('d/m/Y H:i') }}</div>
    <div class="small mt-1 fw-semibold"><i class="bi bi-hourglass-split me-1"></i><span data-countdown="{{ $r->expires_at->toIso8601String() }}"></span></div>
  </div></a></div>
  @empty
  <div class="col-12 text-body-secondary">Chưa có yêu cầu nào đang mở.</div>
  @endforelse
</div>
<div class="mt-4">{{ $items->links() }}</div>
@include('requests._countdown')
@endsection
