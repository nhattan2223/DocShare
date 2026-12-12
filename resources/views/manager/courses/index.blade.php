@extends('layouts.app')
@section('title', 'Học phần của trường')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Học phần của trường</h1>
  <a class="btn btn-primary rounded-pill" href="{{ route('manager.courses.create') }}"><i class="bi bi-plus-lg me-1"></i>Thêm học phần</a>
</div>
<form class="row g-2 mb-3" method="GET">
  <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Tên hoặc mã học phần"></div>
  <div class="col-md-3"><select name="subject_id" class="form-select"><option value="">Mọi môn chung</option>
    @foreach ($subjects as $s)<option value="{{ $s->id }}" @selected(request('subject_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="col-md-3"><select name="status" class="form-select"><option value="">Mọi trạng thái</option>
    <option value="active" @selected(request('status')==='active')>Hoạt động</option><option value="inactive" @selected(request('status')==='inactive')>Ngừng hoạt động</option></select></div>
  <div class="col-auto"><button class="btn btn-outline-primary">Lọc</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Học phần</th><th>Môn chung</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
  @forelse ($items as $it)
  <tr>
    <td>{{ $it->name }}@if($it->code)<div class="small text-body-secondary">{{ $it->code }}</div>@endif</td>
    <td>{{ $it->subject->name }}</td>
    <td><span class="badge {{ $it->status==='active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $it->status==='active' ? 'Hoạt động' : 'Ngừng hoạt động' }}</span></td>
    <td class="text-end text-nowrap">
      <a class="btn btn-sm btn-outline-primary" href="{{ route('manager.courses.edit',$it->id) }}" title="Sửa"><i class="bi bi-pencil"></i></a>
      <form method="POST" action="{{ route('manager.courses.status',$it->id) }}" class="d-inline" onsubmit="return confirm('Đổi trạng thái học phần này?')">@csrf @method('PATCH')
        <button class="btn btn-sm btn-outline-secondary" title="Bật/tắt hoạt động"><i class="bi bi-toggle-{{ $it->status==='active' ? 'on' : 'off' }}"></i></button></form>
      <form method="POST" action="{{ route('manager.courses.destroy',$it->id) }}" class="d-inline" onsubmit="return confirm('Xóa học phần này?')">@csrf @method('DELETE')
        <button class="btn btn-sm btn-outline-danger" title="Xóa"><i class="bi bi-trash"></i></button></form>
    </td>
  </tr>
  @empty
  <tr><td colspan="4" class="text-body-secondary">Chưa có học phần nào.</td></tr>
  @endforelse
</table></div></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
