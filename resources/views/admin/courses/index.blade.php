@extends('layouts.app')
@section('title', 'Học phần')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Học phần</h1>
  <a class="btn btn-primary rounded-pill" href="{{ route('admin.courses.create') }}"><i class="bi bi-plus-lg me-1"></i>Thêm học phần</a>
</div>
<form class="row g-2 mb-3" method="GET">
  <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Tên hoặc mã học phần"></div>
  <div class="col-md-3"><select name="university_id" class="form-select"><option value="">Mọi trường</option>
    @foreach ($universities as $u)<option value="{{ $u->id }}" @selected(request('university_id')==$u->id)>{{ $u->short_name ?? $u->name }}</option>@endforeach</select></div>
  <div class="col-md-3"><select name="subject_id" class="form-select"><option value="">Mọi môn chung</option>
    @foreach ($subjects as $s)<option value="{{ $s->id }}" @selected(request('subject_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-md-2"><select name="status" class="form-select"><option value="">Mọi trạng thái</option>
    <option value="active" @selected(request('status')==='active')>Hoạt động</option>
    <option value="inactive" @selected(request('status')==='inactive')>Ngừng hoạt động</option></select></div>
  <div class="col-auto"><button class="btn btn-outline-primary">Lọc</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Học phần</th><th>Trường</th><th>Môn chung</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
  @forelse ($items as $it)
  <tr>
    <td>{{ $it->name }}@if($it->code)<div class="small text-body-secondary">{{ $it->code }}</div>@endif</td>
    <td>{{ $it->university->short_name ?? $it->university->name }}</td><td>{{ $it->subject->name }}</td>
    <td><span class="badge {{ $it->status==='active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $it->status==='active' ? 'Hoạt động' : 'Ngừng hoạt động' }}</span></td>
    <td class="text-end text-nowrap">
      <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.courses.edit',$it) }}" title="Sửa"><i class="bi bi-pencil"></i></a>
      <form method="POST" action="{{ route('admin.courses.status',$it) }}" class="d-inline" onsubmit="return confirm('Đổi trạng thái học phần này?')">@csrf @method('PATCH')
        <button class="btn btn-sm btn-outline-secondary" title="Bật/tắt hoạt động"><i class="bi bi-toggle-{{ $it->status==='active' ? 'on' : 'off' }}"></i></button></form>
      <form method="POST" action="{{ route('admin.courses.destroy',$it) }}" class="d-inline" onsubmit="return confirm('Xóa học phần này?')">@csrf @method('DELETE')
        <button class="btn btn-sm btn-outline-danger" title="Xóa"><i class="bi bi-trash"></i></button></form>
    </td>
  </tr>
  @empty
  <tr><td colspan="5" class="text-body-secondary">Chưa có học phần nào.</td></tr>
  @endforelse
</table></div></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
