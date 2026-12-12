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
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Tài liệu</th><th>Trường · Học phần</th><th>Trạng thái</th><th>Ngày đăng</th><th class="text-end">Thao tác</th></tr></thead>
  @forelse ($items as $d)
  <tr>
    <td>{{ $d->title }}<div class="small text-body-secondary">{{ $d->original_name }} · {{ number_format($d->file_size/1048576, 1) }} MB</div>
      @if ($d->preview_status === 'pending')<div class="small text-body-secondary"><i class="bi bi-hourglass-split"></i> Đang tạo bản xem trước</div>@endif
      @if ($d->preview_status === 'failed')<div class="small text-danger">Không tạo được bản xem trước</div>@endif</td>
    <td>
      @if ($d->course_id){{ $d->university->short_name ?? $d->university->name }} · {{ $d->course->name }}
      @else {{ $d->custom_university_name ?? ($d->university->short_name ?? $d->university?->name) }} · {{ $d->custom_course_name }} <span class="small text-body-secondary">(chờ thêm vào hệ thống)</span>
      @endif
    </td>
    <td><span class="badge {{ $labels[$d->status][1] }}">{{ $labels[$d->status][0] }}</span>
      @if ($d->status==='rejected' && $d->reject_reason)<div class="small text-danger">{{ $d->reject_reason }}</div>@endif
      @if ($d->status==='removed' && $d->removed_reason)<div class="small text-danger">{{ $d->removed_reason }}</div>@endif</td>
    <td>{{ $d->created_at->format('d/m/Y H:i') }}</td>
    <td class="text-end text-nowrap">
      <a class="btn btn-sm btn-outline-primary" href="{{ route('documents.download',$d) }}" title="Tải xuống"><i class="bi bi-download"></i></a>
      @if ($d->status !== 'removed')
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('documents.edit',$d) }}" title="Sửa tiêu đề/mô tả"><i class="bi bi-pencil"></i></a>
      @endif
      @if ($d->preview_status === 'failed')
        <form method="POST" action="{{ route('documents.regenerate',$d) }}" class="d-inline">@csrf
          <button class="btn btn-sm btn-outline-secondary" title="Tạo lại bản xem trước"><i class="bi bi-arrow-repeat"></i></button></form>
      @endif
      @can('delete', $d)
        <form method="POST" action="{{ route('documents.destroy',$d) }}" class="d-inline" onsubmit="return confirm('Xóa tài liệu này? Không thể hoàn tác.')">@csrf @method('DELETE')
          <button class="btn btn-sm btn-outline-danger" title="Xóa"><i class="bi bi-trash"></i></button></form>
      @endcan
    </td>
  </tr>
  @empty
  <tr><td colspan="5" class="text-body-secondary">Bạn chưa đăng tài liệu nào.</td></tr>
  @endforelse
</table></div></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
