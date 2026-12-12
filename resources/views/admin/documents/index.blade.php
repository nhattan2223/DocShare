@extends('layouts.app')
@section('title', 'Quản lý tài liệu')
@section('content')
<h1 class="h3 mb-3">Quản lý tài liệu</h1>
<form class="row g-2 mb-3" method="GET">
  <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Tìm theo tiêu đề"></div>
  <div class="col-md-3"><select name="status" class="form-select"><option value="">Mọi trạng thái</option>
    @foreach (['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Bị từ chối','removed'=>'Đã bị gỡ'] as $v => $l)
      <option value="{{ $v }}" @selected(request('status')===$v)>{{ $l }}</option>@endforeach</select></div>
  <div class="col-md-3"><select name="university_id" class="form-select"><option value="">Mọi trường</option>
    @foreach ($universities as $u)<option value="{{ $u->id }}" @selected(request('university_id')==$u->id)>{{ $u->short_name ?? $u->name }}</option>@endforeach</select></div>
  <div class="col-auto"><button class="btn btn-outline-primary">Lọc</button></div>
</form>
@php $labels = ['pending'=>['Chờ duyệt','text-bg-warning'],'approved'=>['Đã duyệt','text-bg-success'],'rejected'=>['Bị từ chối','text-bg-danger'],'removed'=>['Đã bị gỡ','text-bg-dark']]; @endphp
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Tài liệu</th><th>Trường · Học phần</th><th>Trạng thái</th><th>Mở khóa</th><th>Ngày đăng</th><th></th></tr></thead>
  @forelse ($items as $d)
  <tr>
    <td>{{ $d->title }}<div class="small text-body-secondary">{{ $d->author?->name }}</div></td>
    <td>{{ $d->university?->short_name ?? $d->university?->name ?? $d->custom_university_name }} · {{ $d->course?->name ?? $d->custom_course_name }}</td>
    <td><span class="badge {{ $labels[$d->status][1] }}">{{ $labels[$d->status][0] }}</span></td>
    <td>{{ $d->unlock_count }}</td>
    <td>{{ $d->created_at->format('d/m/Y') }}</td>
    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.documents.show', $d) }}">Chi tiết</a></td>
  </tr>
  @empty
  <tr><td colspan="6" class="text-body-secondary">Không có tài liệu nào.</td></tr>
  @endforelse
</table></div></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
