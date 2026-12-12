@extends('layouts.app')
@section('title', 'Chính sách quyền riêng tư')

@section('content')
<article class="mx-auto py-3 lh-lg" style="max-width: 48rem">
  <h1 class="h2 fw-bold">Chính sách quyền riêng tư</h1>
  <p>DocShare giúp bạn tìm kiếm và chia sẻ tài liệu học tập. Trang này giải thích cách DocShare sử dụng thông tin của bạn khi bạn tạo tài khoản và sử dụng thư viện.</p>

  <h2 class="h5 mt-4">Đăng nhập bằng Google</h2>
  <p>Khi bạn chọn đăng nhập bằng Google, DocShare nhận tên, địa chỉ email, trạng thái xác minh email và mã định danh tài khoản Google. DocShare kiểm tra trạng thái xác minh và lưu tên, email cùng mã định danh để tạo hồ sơ và nhận diện bạn trong những lần đăng nhập sau.</p>
  <p>DocShare dùng Gmail API với tài khoản gửi thư của hệ thống để gửi email xác minh và đặt lại mật khẩu. Người dùng đăng nhập bằng Google không cần cấp quyền đọc hay gửi thư từ hộp thư cá nhân.</p>

  <h2 class="h5 mt-4">Dữ liệu tài khoản và hoạt động</h2>
  <p>DocShare lưu thông tin hồ sơ, tài liệu bạn tải lên, bộ sưu tập, lượt xem, lượt mở khóa và giao dịch điểm để cung cấp thư viện, hiển thị lịch sử và tính số dư. Cookie phiên giúp duy trì đăng nhập khi bạn chuyển trang.</p>

  <h2 class="h5 mt-4">Lưu trữ và chia sẻ</h2>
  <p>Ứng dụng chạy trên Render, lưu dữ liệu tài khoản và hoạt động trên Aiven, lưu tệp và ảnh xem trước trên Supabase. Các dịch vụ này xử lý dữ liệu để vận hành DocShare. Người kiểm duyệt có thể xem tài liệu bạn gửi. Khách truy cập có thể xem ảnh xem trước của tài liệu đã duyệt.</p>

  <h2 class="h5 mt-4">Quản lý và xóa dữ liệu</h2>
  <p>Bạn có thể thu hồi quyền truy cập của DocShare trong <a href="https://myaccount.google.com/connections">tài khoản Google</a>. Dữ liệu đã lưu trên DocShare vẫn còn sau khi thu hồi quyền. Để yêu cầu xem, sửa hoặc xóa dữ liệu, hãy gửi yêu cầu từ email đã đăng ký đến <a href="mailto:nhattan2224@gmail.com">nhattan2224@gmail.com</a>.</p>
</article>
@endsection
