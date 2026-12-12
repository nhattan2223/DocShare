@extends('layouts.auth')
@section('title', 'Đăng ký')
@section('content')
<h1 class="h4 mb-3">Tạo tài khoản</h1>
<form method="POST" action="{{ route('register') }}">@csrf
  <div class="mb-3"><label class="form-label">Họ tên</label><input name="name" value="{{ old('name') }}" maxlength="100" class="form-control" required autofocus></div>
  <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Mật khẩu (tối thiểu 8 ký tự)</label><input type="password" name="password" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Nhập lại mật khẩu</label><input type="password" name="password_confirmation" class="form-control" required></div>
  <button class="btn btn-primary rounded-pill w-100">Đăng ký</button>
</form>
<div class="text-center text-body-secondary my-3">hoặc</div>
<a class="btn btn-outline-secondary rounded-pill w-100" href="{{ route('google.redirect') }}"><i class="bi bi-google me-2"></i>Đăng ký với Google</a>
<p class="text-center mt-3 mb-0">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p>
@endsection
