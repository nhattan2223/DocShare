@extends('layouts.app')
@section('title', 'Tài liệu chờ duyệt')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Tài liệu chờ duyệt</h1>
  @if ($isAdmin)
    <form method="GET" class="d-flex gap-2">
      <select name="role" class="form-select"><option value="">Mọi người duyệt</option>
        <option value="manager" @selected(request('role')==='manager')>Manager hoặc Admin duyệt được</option>
        <option value="admin" @selected(request('role')==='admin')>Chỉ Admin duyệt được (trường mới)</option></select>
      <button class="btn btn-outline-primary">Lọc</button>
    </form>
  @endif
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Tài liệu</th><th>Trường · Học phần (người dùng nhập)</th><th>Người duyệt</th><th>Ngày gửi</th><th class="text-end"></th></tr></thead>
  @forelse ($items as $d)
  <tr>
    <td>{{ $d->title }}<div class="small text-body-secondary">{{ $d->author?->name }}</div></td>
    <td>
      {{ $d->university ? ($d->university->short_name ?? $d->university->name) : $d->custom_university_name }} · {{ $d->custom_course_name }}
      @if ($d->university && $d->university->status === 'inactive')<div class="small text-danger">Trường đang ngừng hoạt động, chưa thể duyệt</div>@endif
    </td>
    <td><span class="badge {{ $d->reviewer_role==='admin' ? 'text-bg-dark' : 'text-bg-primary' }}">{{ $d->reviewer_role==='admin' ? 'Chỉ Admin' : 'Manager / Admin' }}</span></td>
    <td>{{ $d->created_at->format('d/m/Y H:i') }}</td>
    <td class="text-end"><a class="btn btn-sm btn-primary rounded-pill" href="{{ route($prefix.'.documents.show', $d->id) }}">Xem và duyệt</a></td>
  </tr>
  @empty
  <tr><td colspan="5" class="text-body-secondary">Không có tài liệu nào đang chờ duyệt.</td></tr>
  @endforelse
</table></div></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
