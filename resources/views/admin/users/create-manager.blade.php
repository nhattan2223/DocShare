@extends('layouts.app')
@section('title', 'Tạo tài khoản Manager')
@section('content')
<h1 class="h3 mb-3">Tạo tài khoản Manager</h1>
<div class="card" style="max-width:640px"><div class="card-body p-4">
<form method="POST" action="{{ route('admin.users.store') }}" autocomplete="off">@csrf
  <div class="mb-3"><label class="form-label">Họ tên</label><input name="name" value="{{ old('name') }}" maxlength="100" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Trường quản lý</label>
    <select name="university_id" class="form-select" required><option value="">-- Chọn trường --</option>
      @foreach ($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id')==$u->id)>{{ $u->name }}</option>@endforeach</select>
    <div class="form-text">Chỉ hiển thị trường đang hoạt động. Không đổi trường của Manager sau khi tạo.</div></div>
  <div class="mb-3"><label class="form-label">Mật khẩu tạm (tối thiểu 8 ký tự)</label><input type="password" name="password" class="form-control" required autocomplete="new-password">
    <div class="form-text">Hãy gửi mật khẩu này cho Manager qua kênh riêng. Manager có thể tự đổi mật khẩu trong menu tài khoản.</div></div>
  <button class="btn btn-primary rounded-pill px-4">Tạo tài khoản</button>
  <a class="btn btn-link" href="{{ route('admin.users.index') }}">Hủy</a>
</form></div></div>
@endsection
