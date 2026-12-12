@extends('layouts.app')
@section('title', 'Yêu cầu của tôi')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Yêu cầu của tôi</h1>
  <a class="btn btn-primary rounded-pill" href="{{ route('requests.create') }}"><i class="bi bi-plus-lg me-1"></i>Tạo yêu cầu</a>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Yêu cầu</th><th>Điểm thưởng</th><th>Trạng thái</th><th>Thời hạn</th><th>File chờ xử lý</th><th></th></tr></thead>
  @forelse ($items as $r)
  @php
    if ($r->status === 'cancelled') { $lb = ['Đã hủy','text-bg-secondary']; }
    elseif ($r->status === 'expired' || ($r->status === 'open' && $r->expires_at->isPast())) { $lb = ['Đã hết hạn','text-bg-dark']; }
    else { $lb = ['Đang mở','text-bg-success']; }
  @endphp
  <tr>
    <td><a href="{{ route('requests.show', $r) }}">{{ $r->title }}</a></td>
    <td>+{{ $r->reward_points }}</td>
    <td><span class="badge {{ $lb[1] }}">{{ $lb[0] }}</span></td>
    <td>{{ $r->expires_at->format('d/m/Y H:i') }}</td>
    <td>{{ $r->pending_count }}</td>
    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('requests.show', $r) }}">Chi tiết</a></td>
  </tr>
  @empty
  <tr><td colspan="6" class="text-body-secondary">Bạn chưa tạo yêu cầu nào.</td></tr>
  @endforelse
</table></div></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
