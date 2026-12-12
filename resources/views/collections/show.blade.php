@extends('layouts.app')
@section('title', $c->name)
@section('content')
@php $link = url('/c/'.$c->share_token); $labels = ['approved'=>null,'pending'=>['Chờ duyệt','text-bg-warning'],'rejected'=>['Bị từ chối','text-bg-danger'],'removed'=>['Đã bị gỡ','text-bg-dark']]; @endphp
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div><h1 class="h3 mb-1">{{ $c->name }}</h1>
    @if ($c->description)<div class="text-body-secondary">{{ $c->description }}</div>@endif</div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-primary rounded-pill" href="{{ route('collections.edit', $c) }}"><i class="bi bi-pencil me-1"></i>Sửa</a>
    <form method="POST" action="{{ route('collections.destroy', $c) }}" onsubmit="return confirm('Xóa bộ sưu tập này? Các tài liệu bên trong không bị ảnh hưởng.')">@csrf @method('DELETE')
      <button class="btn btn-outline-danger rounded-pill"><i class="bi bi-trash me-1"></i>Xóa</button></form>
  </div>
</div>

<div class="card mb-3"><div class="card-body">
  @if ($c->visibility === 'public')
    <label class="form-label small mb-1">Link chia sẻ (công khai)</label>
    <div class="input-group mb-2">
      <input id="shareLink" class="form-control" value="{{ $link }}" readonly>
      <button class="btn btn-outline-primary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('shareLink').value);this.textContent='Đã sao chép'">Sao chép</button>
    </div>
  @else
    <div class="text-body-secondary mb-2">Bộ sưu tập đang ở chế độ riêng tư, link chia sẻ chưa dùng được. Đổi sang "Công khai" để chia sẻ.</div>
  @endif
  <form method="POST" action="{{ route('collections.regenerate', $c) }}" onsubmit="return confirm('Link cũ sẽ không dùng được nữa. Tiếp tục?')">@csrf
    <button class="btn btn-link p-0 small">Tạo link mới (thu hồi link cũ)</button></form>
</div></div>

<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Tài liệu</th><th>Học phần</th><th>Thêm lúc</th><th></th></tr></thead>
  @forelse ($docs as $d)
  <tr>
    <td>
      @if ($d->status === 'approved')<a href="{{ route('documents.show', $d) }}">{{ $d->title }}</a>@else{{ $d->title }}@endif
      @if ($labels[$d->status])<span class="badge {{ $labels[$d->status][1] }} ms-1">{{ $labels[$d->status][0] }}</span>@endif
    </td>
    <td>{{ $d->course?->name }}</td>
    <td>{{ \Carbon\Carbon::parse($d->pivot->created_at)->format('d/m/Y') }}</td>
    <td class="text-end"><form method="POST" action="{{ route('collections.documents.remove', [$c, $d->id]) }}">@csrf @method('DELETE')
      <button class="btn btn-sm btn-outline-danger" title="Bỏ khỏi bộ sưu tập"><i class="bi bi-x-lg"></i></button></form></td>
  </tr>
  @empty
  <tr><td colspan="4" class="text-body-secondary">Chưa có tài liệu nào. Hãy mở một tài liệu và chọn "Thêm vào bộ sưu tập".</td></tr>
  @endforelse
</table></div></div>
<div class="mt-3">{{ $docs->links() }}</div>
@endsection
