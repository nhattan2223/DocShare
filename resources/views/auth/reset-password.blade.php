@extends('layouts.auth')
@section('title', 'Đặt lại mật khẩu')
@section('content')
<h1 class="h4 mb-3">Đặt lại mật khẩu</h1>
<form method="POST" action="{{ route('password.update') }}">@csrf
  <input type="hidden" name="token" value="{{ $token }}">
  <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ request('email', old('email')) }}" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Mật khẩu mới</label><input type="password" name="password" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Nhập lại mật khẩu</label><input type="password" name="password_confirmation" class="form-control" required></div>
  <button class="btn btn-primary rounded-pill w-100">Đổi mật khẩu</button>
</form>
@endsection
