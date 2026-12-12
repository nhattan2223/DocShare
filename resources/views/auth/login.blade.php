@extends('layouts.auth')
@section('title', 'Đăng nhập')
@section('content')
<h1 class="h4 mb-3">Đăng nhập</h1>
<form method="POST" action="{{ route('login') }}">@csrf
  <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus></div>
  <div class="mb-3"><label class="form-label">Mật khẩu</label><input type="password" name="password" class="form-control" required></div>
  <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" value="1" id="rm"><label class="form-check-label" for="rm">Ghi nhớ đăng nhập</label></div>
  <button class="btn btn-primary rounded-pill w-100">Đăng nhập</button>
</form>
@if (session('unverified_email'))
  <form method="POST" action="{{ route('verification.resend') }}" class="mt-2">@csrf
    <input type="hidden" name="email" value="{{ session('unverified_email') }}">
    <button class="btn btn-outline-primary rounded-pill w-100">Gửi lại email xác minh</button>
  </form>
@endif
<div class="text-center text-body-secondary my-3">hoặc</div>
<a class="btn btn-outline-secondary rounded-pill w-100" href="{{ route('google.redirect') }}"><i class="bi bi-google me-2"></i>Đăng nhập với Google</a>
<p class="text-center mt-3 mb-0"><a href="{{ route('password.request') }}">Quên mật khẩu?</a> · <a href="{{ route('register') }}">Tạo tài khoản</a></p>
@endsection
