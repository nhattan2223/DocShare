@extends('layouts.app')
@section('title', $req->title)
@section('content')
@php
  if ($req->status === 'cancelled') { $lb = ['Đã hủy','text-bg-secondary']; }
  elseif ($req->status === 'expired' || ($req->status === 'open' && $req->expires_at->isPast())) { $lb = ['Đã hết hạn','text-bg-dark']; }
  else { $lb = ['Đang mở','text-bg-success']; }
  $ol = ['pending'=>['Chờ xử lý','text-bg-warning'],'accepted'=>['Đã chấp nhận','text-bg-success'],'rejected'=>['Bị từ chối','text-bg-danger']];
@endphp
<div class="card mb-4"><div class="card-body p-4">
  <div class="d-flex justify-content-between flex-wrap gap-2">
    <h1 class="h4 fw-bold mb-0">{{ $req->title }}</h1>
    <div><span class="badge {{ $lb[1] }}">{{ $lb[0] }}</span> <span class="badge text-bg-primary">+{{ $req->reward_points }} điểm</span></div>
  </div>
  @if ($req->description)<p class="mt-3 mb-2" style="white-space:pre-line">{{ $req->description }}</p>@endif
  <div class="small text-body-secondary mt-2"><i class="bi bi-person me-1"></i>{{ $req->user->name }} · hết hạn {{ $req->expires_at->format('d/m/Y H:i') }}@if ($openNow) · <strong data-countdown="{{ $req->expires_at->toIso8601String() }}" data-reload="1"></strong>@endif</div>
  @if ($isOwner && $openNow)
    <form method="POST" action="{{ route('requests.cancel', $req) }}" class="mt-3" onsubmit="return confirm('Hủy yêu cầu? Các file đang chờ sẽ bị từ chối.')">@csrf
      <button class="btn btn-outline-danger rounded-pill btn-sm">Hủy yêu cầu</button></form>
  @endif
</div></div>

@if ($isOwner)
  <h2 class="h5 fw-bold mb-3">File được gửi ({{ $offers->count() }})</h2>
  <p class="small text-body-secondary">Chỉ bạn nhìn thấy các file này. File được chấp nhận chỉ phục vụ bạn, không trở thành tài liệu công khai.</p>
  <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Người gửi</th><th>File</th><th>Ghi chú</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
    @forelse ($offers as $o)
    <tr>
      <td>{{ $o->user->name }}<div class="small text-body-secondary">{{ $o->created_at->format('d/m/Y H:i') }}</div></td>
      <td>{{ $o->original_name }}<div class="small text-body-secondary">{{ number_format($o->file_size/1048576, 1) }} MB</div></td>
      <td style="white-space:pre-line">{{ $o->note }}</td>
      <td><span class="badge {{ $ol[$o->status][1] }}">{{ $ol[$o->status][0] }}</span>
        @if ($o->status==='rejected' && $o->reject_reason)<div class="small text-body-secondary">{{ $o->reject_reason }}</div>@endif</td>
      <td class="text-end">
        @if (!$o->hasFile())
          <span class="small text-body-secondary">File đã được xóa</span>
        @elseif ($o->status === 'accepted')
          <a class="btn btn-sm btn-outline-primary" href="{{ route('offers.download', $o) }}"><i class="bi bi-download"></i> Tải file gốc</a>
        @elseif ($o->status === 'pending' && $openNow)
          <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#offerPreview"
            data-preview="{{ route('offers.preview', $o) }}" data-filename="{{ $o->original_name }}">Xem trước</button>
        @endif
        @if ($o->status === 'pending' && $openNow)
          <form method="POST" action="{{ route('offers.accept', $o) }}" class="d-inline" onsubmit="return confirm('Chấp nhận file này? Người gửi sẽ nhận +{{ $req->reward_points }} điểm.')">@csrf
            <button class="btn btn-sm btn-success" title="Chấp nhận"><i class="bi bi-check-lg"></i></button></form>
          <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#rj{{ $o->id }}" title="Từ chối"><i class="bi bi-x-lg"></i></button>
        @endif
      </td>
    </tr>
    @if ($o->status === 'pending' && $openNow)
    <tr class="collapse" id="rj{{ $o->id }}"><td colspan="5">
      <form method="POST" action="{{ route('offers.reject', $o) }}" class="d-flex gap-2">@csrf
        <input name="reason" maxlength="500" class="form-control" placeholder="Lý do từ chối (không bắt buộc)">
        <button class="btn btn-danger text-nowrap">Từ chối</button></form></td></tr>
    @endif
    @empty
    <tr><td colspan="5" class="text-body-secondary">Chưa có file nào được gửi.</td></tr>
    @endforelse
  </table></div></div>
  @if ($openNow) @include('requests._offer-preview') @endif
@else
  @if ($openNow)
    <div class="card mb-4"><div class="card-body p-4">
      <h2 class="h5 fw-bold">Gửi file đáp ứng yêu cầu</h2>
      @if ($remaining > 0)
        <form method="POST" action="{{ route('offers.store', $req) }}" enctype="multipart/form-data">@csrf
          <div class="mb-3"><label class="form-label">File (PDF, DOCX, PPTX, tối đa 20 MB)</label>
            <input type="file" name="file" accept=".pdf,.docx,.pptx" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Ghi chú (không bắt buộc, tối đa 500 ký tự)</label>
            <textarea name="note" rows="2" maxlength="500" class="form-control">{{ old('note') }}</textarea></div>
          <button class="btn btn-primary rounded-pill px-4">Gửi file</button>
          <span class="small text-body-secondary ms-2">Bạn còn {{ $remaining }} lượt gửi. Chỉ người đăng yêu cầu xem được file.</span>
        </form>
      @else
        <p class="text-body-secondary mb-0">Bạn đã gửi tối đa {{ config('docshare.max_offers_per_request') }} file cho yêu cầu này.</p>
      @endif
    </div></div>
  @endif

  <h2 class="h5 fw-bold mb-3">File tôi đã gửi</h2>
  <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>File</th><th>Trạng thái</th><th class="text-end"></th></tr></thead>
    @forelse ($offers as $o)
    <tr>
      <td>{{ $o->original_name }}<div class="small text-body-secondary">{{ $o->created_at->format('d/m/Y H:i') }}</div></td>
      <td><span class="badge {{ $ol[$o->status][1] }}">{{ $ol[$o->status][0] }}</span>
        @if ($o->status==='rejected' && $o->reject_reason)<div class="small text-body-secondary">{{ $o->reject_reason }}</div>@endif</td>
      <td class="text-end">
        @if ($o->status === 'pending')
          <form method="POST" action="{{ route('offers.destroy', $o) }}" class="d-inline" onsubmit="return confirm('Xóa file này?')">@csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger" title="Xóa file"><i class="bi bi-trash"></i></button></form>
        @endif
      </td>
    </tr>
    @empty
    <tr><td colspan="3" class="text-body-secondary">Bạn chưa gửi file nào.</td></tr>
    @endforelse
  </table></div></div>
@endif
@if ($openNow)@include('requests._countdown')@endif
@endsection
