@extends('layouts.auth')
@section('title', 'Xác minh email')
@section('content')
<h1 class="h4 mb-2">Kiểm tra email của bạn</h1>
<p class="text-body-secondary">Link xác minh có hiệu lực 60 phút. Xác minh xong bạn mới đăng nhập được và nhận điểm thưởng đăng ký.</p>
<form method="POST" action="{{ route('verification.resend') }}">@csrf
  <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ session('email', old('email')) }}" class="form-control" required></div>
  <button class="btn btn-primary rounded-pill w-100">Gửi lại email xác minh</button>
</form>
<p class="text-center mt-3 mb-0"><a href="{{ route('login') }}">Về trang đăng nhập</a></p>
@endsection
