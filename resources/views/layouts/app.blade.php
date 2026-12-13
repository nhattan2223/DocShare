<!doctype html>
<html lang="vi">
<head>@include('partials.head')</head>
<body>
@php
  $u = auth()->user();
  $nav = match ($u?->role) {
    'admin' => [['/admin','Tổng quan'],['/admin/universities','Trường'],['/admin/subjects','Môn chung'],['/admin/courses','Học phần'],['/admin/documents/pending','Chờ duyệt'],['/admin/documents','Tài liệu'],['/admin/users','Tài khoản'],['/admin/statistics','Thống kê']],
    'manager' => [['/manager/documents','Chờ duyệt'],['/manager/documents/history','Lịch sử duyệt'],['/manager/courses','Học phần'],['/manager/statistics','Thống kê']],
    null => [['/','Trang chủ'],['/documents','Thư viện']],
    default => [['/','Trang chủ'],['/documents','Thư viện'],['/requests','Yêu cầu'],['/collections','Bộ sưu tập'],['/documents/mine','Tài liệu đã tải lên'],['/documents/unlocked','Tài liệu đã mở khóa']],
  };
  // Chỉ tô sáng MỘT mục: mục có đường dẫn khớp dài nhất
  $cur = '/' . ltrim(request()->path(), '/');
  $match = collect($nav)->pluck(0)->filter(fn ($h) => $h === '/' ? $cur === '/' : ($cur === $h || str_starts_with($cur, $h . '/')))
      ->sortByDesc(fn ($h) => strlen($h))->first();
  $unread = ($u && $u->role === 'user') ? \App\Models\UserNotification::where('user_id',$u->id)->whereNull('read_at')->count() : 0;
@endphp
<nav class="navbar navbar-expand-lg bg-body sticky-top px-lg-4 py-2">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="{{ $u ? $u->homeUrl() : '/' }}">
      <img src="{{ asset('images/logo.png') }}" class="brand-logo" alt="" onerror="this.style.display='none'">
      <span>Không gian học tập</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto gap-1 ms-lg-3">
        @foreach ($nav as [$href, $label])
          <li class="nav-item"><a class="nav-link {{ $href === $match ? 'active' : '' }}" href="{{ $href }}">{{ $label }}</a></li>
        @endforeach
      </ul>
      <div class="d-flex align-items-center gap-2">
        @auth
          @if ($u->role === 'user')
            <div class="dropdown">
              <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="dropdown"><i class="bi bi-plus-lg me-1"></i>Tạo mới</button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="/documents/create">Đăng tài liệu</a></li>
                <li><a class="dropdown-item" href="/requests/create">Tạo yêu cầu tài liệu</a></li>
                <li><a class="dropdown-item" href="/collections/create">Tạo bộ sưu tập</a></li>
              </ul>
            </div>
            <a class="bell" href="/notifications" title="Thông báo"><i class="bi bi-bell"></i>
              @if ($unread)<span class="position-absolute top-0 end-0 badge rounded-pill text-bg-danger">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
            </a>
          @endif
          <div class="dropdown">
            <button class="avatar" data-bs-toggle="dropdown" title="{{ $u->name }}">{{ mb_strtoupper(mb_substr($u->name,0,1)) }}</button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><span class="dropdown-item-text text-body-secondary">{{ $u->name }}@if($u->role==='user') · {{ number_format($u->balance) }} điểm @endif</span></li>
              @if ($u->role === 'user')
                <li><a class="dropdown-item" href="/profile">Trang cá nhân</a></li>
              @endif
              @if ($u->role !== 'user')<li><a class="dropdown-item" href="{{ route('account.password') }}">Đổi mật khẩu</a></li>@endif
              <li><hr class="dropdown-divider"></li>
              <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item">Đăng xuất</button></form></li>
            </ul>
          </div>
        @else
          <a class="btn btn-outline-primary rounded-pill px-4" href="{{ route('login') }}">Đăng nhập</a>
          <a class="btn btn-primary rounded-pill px-4" href="{{ route('register') }}">Đăng ký</a>
        @endauth
      </div>
    </div>
  </div>
</nav>
<main class="container-xxl py-4 px-lg-4">
  @include('partials.flash')
  @yield('content')
</main>
<footer class="border-top py-4">
  <div class="container-xxl d-flex flex-wrap justify-content-center gap-3 small">
    <span class="text-body-secondary">DocShare</span>
    <a href="{{ route('privacy') }}">Chính sách quyền riêng tư</a>
    <a href="{{ route('terms') }}">Điều khoản sử dụng</a>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
