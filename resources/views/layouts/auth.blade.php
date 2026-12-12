<!doctype html>
<html lang="vi">
<head>@include('partials.head')</head>
<body class="auth-bg d-flex align-items-center justify-content-center min-vh-100 p-3">
<div class="card shadow-lg border-0 rounded-4 w-100" style="max-width:440px">
  <div class="card-body p-4 p-md-5">
    <a class="d-flex align-items-center gap-2 fw-bold text-body text-decoration-none mb-3" href="/">
      <img src="{{ asset('images/logo.png') }}" class="brand-logo" alt="" onerror="this.style.display='none'">
      <span>Không gian học tập</span>
    </a>
    @include('partials.flash')
    @yield('content')
  </div>
</div>
</body>
</html>
