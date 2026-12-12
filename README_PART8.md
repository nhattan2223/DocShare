# Gắn gói quản lý tài khoản + Manager quản lý học phần

1. Chép đè app/, routes/, resources/ vào dự án (routes/admin.php, routes/manager.php, layouts/app.blade.php, Manager\DocumentController được cập nhật).
2. routes/web.php: thêm  require __DIR__.'/account.php';
3. Middleware 'role' nhận nhiều vai trò: role:admin,manager (EnsureRole đã dùng ...$roles).
4. Khóa tài khoản xóa luôn các dòng trong bảng sessions của người đó (SESSION_DRIVER=database).
5. Mục "Thống kê" ở menu Admin/Manager sẽ 404 cho tới khi làm phần thống kê.
