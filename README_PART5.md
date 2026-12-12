# Gắn gói Phần 5

1. Chép đè app/, config/, routes/, resources/ vào dự án (Document.php và DocumentPolicy.php được cập nhật).
2. routes/web.php:
   - XÓA route '/' mặc định của Laravel (welcome).
   - Thêm SAU dòng require documents.php:   require __DIR__.'/browse.php';
     (phải đứng sau để /documents/create và /documents/mine không bị /documents/{document} chặn; route show đã có whereNumber).
3. bootstrap/app.php, trong $middleware->alias([...]) thêm:
     'student' => \App\Http\Middleware\RedirectStaffFromStudentArea::class,
4. Layout nav đã trỏ sẵn /documents; các mục Yêu cầu, Bộ sưu tập sẽ 404 cho tới khi làm các phần đó.
5. Nút "Mở khóa" hiện bị khóa (disabled) cho tới khi có route documents.unlock (Phần 6).
6. RecommendationService::forget($userId) cần được gọi khi người dùng vừa mở khóa tài liệu (Phần 6).
