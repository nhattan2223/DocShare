@extends('layouts.auth')
@section('title', 'Quên mật khẩu')
@section('content')
<h1 class="h4 mb-3">Quên mật khẩu</h1>
<form method="POST" action="{{ route('password.email') }}">@csrf
  <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus></div>
  <button class="btn btn-primary rounded-pill w-100">Gửi hướng dẫn đặt lại</button>
</form>
<p class="text-center mt-3 mb-0"><a href="{{ route('login') }}">Quay lại đăng nhập</a></p>
@endsection
