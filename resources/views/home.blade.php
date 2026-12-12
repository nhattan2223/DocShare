@extends('layouts.app')
@section('title', 'Trang chủ')
@section('content')
<div class="hero mb-4">
  <h1 class="fw-bold mb-3">Bạn muốn học gì hôm nay?</h1>
  <form action="{{ route('documents.index') }}" method="GET" class="bg-body rounded-pill border d-flex align-items-center px-3 py-1" style="max-width:930px">
    <i class="bi bi-search text-body-secondary mx-2"></i>
    <input name="q" class="form-control border-0 shadow-none bg-transparent" placeholder="Tìm tài liệu hoặc học phần" maxlength="100">
    <button class="btn btn-primary rounded-pill px-4">Tìm kiếm</button>
  </form>
</div>

@guest
<div class="card border-0 mb-4" style="background:var(--ds-soft)"><div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3 p-4">
  <div><div class="h5 fw-bold mb-1">Tham gia để chia sẻ và mở khóa tài liệu</div>
    <div class="text-body-secondary">Đăng ký tài khoản và nhận ngay +{{ config('points.signup') }} điểm thưởng.</div></div>
  <div class="d-flex gap-2"><a class="btn btn-primary rounded-pill px-4" href="{{ route('register') }}">Đăng ký</a>
    <a class="btn btn-outline-primary rounded-pill px-4" href="{{ route('login') }}">Đăng nhập</a></div>
</div></div>
@endguest

<div class="d-flex justify-content-between align-items-center mt-4 mb-3">
  <h2 class="h3 fw-bold mb-0">{{ auth()->check() ? 'Gợi ý cho bạn' : 'Tài liệu nổi bật' }}</h2>
  <a href="{{ route('documents.index') }}">Xem tất cả</a>
</div>
<div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
  @forelse ($recommended as $d)<div class="col">@include('partials.doc-card')</div>
  @empty<div class="col-12 text-body-secondary">Chưa có tài liệu nào.</div>@endforelse
</div>

<h2 class="h3 fw-bold mt-5 mb-3">Tài liệu mới</h2>
<div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
  @forelse ($latest as $d)<div class="col">@include('partials.doc-card')</div>
  @empty<div class="col-12 text-body-secondary">Chưa có tài liệu nào.</div>@endforelse
</div>
@endsection
