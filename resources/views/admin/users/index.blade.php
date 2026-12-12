@extends('layouts.app')
@section('title', 'Tài khoản')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Tài khoản</h1>
  <a class="btn btn-primary rounded-pill" href="{{ route('admin.users.create-manager') }}"><i class="bi bi-person-plus me-1"></i>Tạo tài khoản Manager</a>
</div>
<form class="row g-2 mb-3" method="GET">
  <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Tên hoặc email"></div>
  <div class="col-md-2"><select name="role" class="form-select"><option value="">Mọi vai trò</option>
    @foreach (['user'=>'Người dùng','manager'=>'Manager','admin'=>'Admin'] as $v=>$l)<option value="{{ $v }}" @selected(request('role')===$v)>{{ $l }}</option>@endforeach</select></div>
  <div class="col-md-2"><select name="status" class="form-select"><option value="">Mọi trạng thái</option>
    <option value="active" @selected(request('status')==='active')>Đang hoạt động</option><option value="locked" @selected(request('status')==='locked')>Bị khóa</option></select></div>
  <div class="col-auto"><button class="btn btn-outline-primary">Lọc</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Tài khoản</th><th>Vai trò</th><th>Trường (Manager)</th><th>Điểm</th><th>Email</th><th>Trạng thái</th><th class="text-end"></th></tr></thead>
  @forelse ($items as $u)
  <tr>
    <td>{{ $u->name }}<div class="small text-body-secondary">{{ $u->email }}@if($u->google_id) · Google @endif</div></td>
    <td><span class="badge {{ ['admin'=>'text-bg-dark','manager'=>'text-bg-primary','user'=>'text-bg-secondary'][$u->role] }}">{{ ['admin'=>'Admin','manager'=>'Manager','user'=>'Người dùng'][$u->role] }}</span></td>
    <td>{{ $u->university ? ($u->university->short_name ?? $u->university->name) : '' }}</td>
    <td>{{ $u->role === 'user' ? number_format($u->balance) : '' }}</td>
    <td>@if($u->email_verified_at)<span class="text-success small">Đã xác minh</span>@else<span class="text-warning small">Chưa xác minh</span>@endif</td>
    <td><span class="badge {{ $u->status==='active' ? 'text-bg-success' : 'text-bg-danger' }}">{{ $u->status==='active' ? 'Hoạt động' : 'Bị khóa' }}</span></td>
    <td class="text-end">
      @if ($u->id !== auth()->id())
        <form method="POST" action="{{ route('admin.users.status', $u) }}" class="d-inline" onsubmit="return confirm('{{ $u->status==='active' ? 'Khóa' : 'Mở khóa' }} tài khoản này?')">@csrf @method('PATCH')
          <button class="btn btn-sm {{ $u->status==='active' ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $u->status==='active' ? 'Khóa' : 'Mở khóa' }}</button></form>
      @endif
    </td>
  </tr>
  @empty
  <tr><td colspan="7" class="text-body-secondary">Không có tài khoản nào.</td></tr>
  @endforelse
</table></div></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
