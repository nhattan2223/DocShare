@extends('layouts.app')
@section('title', $doc->title)
@section('content')
@php $u = auth()->user(); $cost = config('points.unlock_cost'); @endphp
<div class="row g-4">
  <div class="col-lg-7">
    <h2 class="h5 mb-3">Xem trước</h2>
    @if ($doc->preview_status === 'ready' && $previewUrls->count())
      @foreach ($previewUrls as $i => $url)
        <div class="card mb-3"><div class="card-body text-center p-2"><img src="{{ $url }}" class="img-fluid rounded" alt="Trang {{ $i + 1 }}" loading="lazy"></div></div>
      @endforeach
      <p class="text-body-secondary small">Chỉ hiển thị {{ $previewUrls->count() }} trang đầu. Mở khóa để tải toàn bộ tài liệu.</p>
    @elseif ($doc->preview_status === 'pending')
      <div class="alert alert-info"><i class="bi bi-hourglass-split me-1"></i>Đang tạo bản xem trước, trang sẽ tự tải lại.</div>
    @else
      <div class="alert alert-secondary">Không có bản xem trước cho tài liệu này.</div>
      @can('regeneratePreview', $doc)
        <form method="POST" action="{{ route('documents.regenerate', $doc) }}">@csrf<button class="btn btn-outline-primary rounded-pill">Tạo lại bản xem trước</button></form>
      @endcan
    @endif
  </div>

  <div class="col-lg-5">
    <div class="card"><div class="card-body p-4">
      <h1 class="h4 fw-bold">{{ $doc->title }}</h1>
      @if ($doc->description)<p class="text-body-secondary" style="white-space:pre-line">{{ $doc->description }}</p>@endif
      <dl class="row small mb-3">
        <dt class="col-4">Tác giả</dt><dd class="col-8">{{ $doc->author->name }}</dd>
        <dt class="col-4">Trường</dt><dd class="col-8">{{ $doc->university?->name }}</dd>
        <dt class="col-4">Học phần</dt><dd class="col-8">{{ $doc->course?->name }}</dd>
        <dt class="col-4">Môn chung</dt><dd class="col-8">{{ $doc->course?->subject?->name }}</dd>
        <dt class="col-4">Định dạng</dt><dd class="col-8">{{ strtoupper($doc->extension) }} · {{ number_format($doc->file_size/1048576, 1) }} MB{{ $doc->page_count ? ' · '.$doc->page_count.' trang' : '' }}</dd>
        <dt class="col-4">Ngày đăng</dt><dd class="col-8">{{ ($doc->approved_at ?? $doc->created_at)->format('d/m/Y') }}</dd>
      </dl>
      <div class="d-flex gap-3 mb-3 text-body-secondary small">
        <span><i class="bi bi-eye me-1"></i>{{ number_format($doc->view_count) }}</span>
        <span><i class="bi bi-unlock me-1"></i>{{ number_format($doc->unlock_count) }}</span>
        <span><i class="bi bi-hand-thumbs-up me-1"></i>{{ number_format($doc->helpful_count) }}</span>
        <span><i class="bi bi-hand-thumbs-down me-1"></i>{{ number_format($doc->unhelpful_count) }}</span>
      </div>

      @if ($doc->status !== 'approved')
        <div class="alert alert-warning mb-0">Tài liệu chưa được hiển thị công khai (trạng thái: {{ $doc->status }}).</div>
      @endif
      @if ($doc->status === 'approved' || $isAuthor)
        @guest
          <a class="btn btn-primary rounded-pill w-100" href="{{ route('login') }}">Đăng nhập để mở khóa</a>
        @else
          @if ($isAuthor || $unlocked)
            <a class="btn btn-primary rounded-pill w-100" href="{{ route('documents.download', $doc) }}"><i class="bi bi-download me-1"></i>Tải xuống</a>
          @elseif ($u->balance < $cost)
            <button class="btn btn-secondary rounded-pill w-100" disabled>Bạn cần thêm {{ $cost - $u->balance }} điểm để mở khóa</button>
          @elseif (Route::has('documents.unlock'))
            <form method="POST" action="{{ route('documents.unlock', $doc) }}">@csrf
              <button class="btn btn-primary rounded-pill w-100">Mở khóa (-{{ $cost }} điểm)</button></form>
          @else
            <button class="btn btn-primary rounded-pill w-100" disabled>Mở khóa (-{{ $cost }} điểm)</button>
          @endif
        @endguest
      @endif
      @include('documents._collect')
    </div></div>
  </div>
</div>
@include('documents._reviews')
@endsection

@if ($doc->preview_status === 'pending')
@push('scripts')
<script>
const k = 'pv{{ $doc->id }}', n = +(sessionStorage.getItem(k) || 0);
if (n < 10) { sessionStorage.setItem(k, n + 1); setTimeout(() => location.reload(), 6000); }
</script>
@endpush
@endif
