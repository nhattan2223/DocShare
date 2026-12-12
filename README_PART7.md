# Gắn gói duyệt / từ chối / gỡ / xóa tài liệu

1. Chép đè app/, routes/, resources/, database/ vào dự án (DocumentPolicy, routes/admin.php, layouts/app.blade.php được cập nhật).
2. routes/web.php: thêm  require __DIR__.'/manager.php';
3. Chạy migration tạo VIEW:  php artisan migrate   (file 2026_01_01_000020_create_v_pending_documents_view.php; nếu bạn đã tạo VIEW này ở bước migration 16 bảng thì xóa file này).
4. Manager: /manager chuyển tới hàng chờ duyệt của trường mình. CRUD học phần và thống kê của Manager làm ở phần sau.
