@extends('layouts.app')
@section('title', 'Tài liệu đã tải lên')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Tài liệu đã tải lên</h1>
  <a class="btn btn-primary rounded-pill" href="{{ route('documents.create') }}"><i class="bi bi-plus-lg me-1"></i>Đăng tài liệu</a>
</div>
@php
  $labels = ['pending'=>['Chờ duyệt','text-bg-warning'],'approved'=>['Đã duyệt','text-bg-success'],'rejected'=>['Bị từ chối','text-bg-danger'],'removed'=>['Đã bị gỡ','text-bg-dark']];
@endphp
<div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
  @forelse ($items as $d)
    <div class="col">
      <x-doc-card :d="$d">
        <span class="badge {{ $labels[$d->status][1] }}">{{ $labels[$d->status][0] }}</span>
        <div class="mt-2">{{ $d->university?->short_name ?? $d->university?->name ?? $d->custom_university_name }}
          @unless ($d->course_id)<span class="text-body-secondary">(chờ thêm vào hệ thống)</span>@endunless
        </div>
        <div>{{ $d->original_name }} · {{ number_format($d->file_size/1048576, 1) }} MB</div>
        <div>Ngày đăng · {{ $d->created_at->format('d/m/Y H:i') }}</div>
      @if ($d->preview_status === 'pending')<div class="small text-body-secondary"><i class="bi bi-hourglass-split"></i> Đang tạo bản xem trước</div>@endif
      @if ($d->preview_status === 'failed')<div class="small text-danger">Không tạo được bản xem trước</div>@endif
      @if ($d->status==='rejected' && $d->reject_reason)<div class="small text-danger">{{ $d->reject_reason }}</div>@endif
      @if ($d->status==='removed' && $d->removed_reason)<div class="small text-danger">{{ $d->removed_reason }}</div>@endif
        <div class="d-flex flex-wrap gap-2 mt-3">
      <a class="btn btn-sm btn-outline-primary" href="{{ route('documents.download',$d) }}" title="Tải xuống"><i class="bi bi-download"></i></a>
      @if ($d->status !== 'removed')
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('documents.edit',$d) }}" title="Sửa tiêu đề/mô tả"><i class="bi bi-pencil"></i></a>
      @endif
      @if ($d->preview_status === 'failed')
        <form method="POST" action="{{ route('documents.regenerate',$d) }}" class="d-inline">@csrf
          <button class="btn btn-sm btn-outline-secondary" title="Tạo lại bản xem trước"><i class="bi bi-arrow-repeat"></i></button></form>
      @endif
      @can('delete', $d)
        <form method="POST" action="{{ route('documents.destroy',$d) }}" class="d-inline" data-confirm="Xóa tài liệu này? Không thể hoàn tác.">@csrf @method('DELETE')
          <button class="btn btn-sm btn-outline-danger" title="Xóa"><i class="bi bi-trash"></i></button></form>
      @endcan
        </div>
      </x-doc-card>
    </div>
  @empty
    <p class="w-100 text-body-secondary">Bạn chưa đăng tài liệu nào.</p>
  @endforelse
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
