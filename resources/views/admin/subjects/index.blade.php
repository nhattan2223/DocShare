@extends('layouts.app')
@section('title', 'Môn học chung')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Môn học chung</h1>
  <a class="btn btn-primary rounded-pill" href="{{ route('admin.subjects.create') }}"><i class="bi bi-plus-lg me-1"></i>Thêm môn</a>
</div>
<form class="row g-2 mb-3" method="GET">
  <div class="col-md-5"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Tìm theo tên môn"></div>
  <div class="col-auto"><button class="btn btn-outline-primary">Tìm</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Tên môn</th><th>Số học phần</th><th class="text-end">Thao tác</th></tr></thead>
  @forelse ($items as $it)
  <tr><td>{{ $it->name }}</td><td>{{ $it->courses_count }}</td>
    <td class="text-end text-nowrap">
      <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.subjects.edit',$it) }}" title="Sửa"><i class="bi bi-pencil"></i></a>
      <form method="POST" action="{{ route('admin.subjects.destroy',$it) }}" class="d-inline" onsubmit="return confirm('Xóa môn này?')">@csrf @method('DELETE')
        <button class="btn btn-sm btn-outline-danger" title="Xóa"><i class="bi bi-trash"></i></button></form></td></tr>
  @empty
  <tr><td colspan="3" class="text-body-secondary">Chưa có môn nào.</td></tr>
  @endforelse
</table></div></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
