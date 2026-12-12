@extends('layouts.app')
@section('title', 'Đổi mật khẩu')
@section('content')
<h1 class="h3 mb-3">Đổi mật khẩu</h1>
<div class="card" style="max-width:520px"><div class="card-body p-4">
<form method="POST" action="{{ route('account.password.update') }}">@csrf @method('PUT')
  <div class="mb-3"><label class="form-label">Mật khẩu hiện tại</label><input type="password" name="current_password" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Mật khẩu mới (tối thiểu 8 ký tự)</label><input type="password" name="password" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Nhập lại mật khẩu mới</label><input type="password" name="password_confirmation" class="form-control" required></div>
  <button class="btn btn-primary rounded-pill px-4">Đổi mật khẩu</button>
</form></div></div>
@endsection
