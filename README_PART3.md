# Gắn gói đăng tài liệu

1. Chép app/, config/, routes/, resources/ vào dự án (CourseController của Admin được cập nhật theo Z2).
2. routes/web.php: thêm  require __DIR__.'/documents.php';
3. .env:
     SUPABASE_URL=https://<project>.supabase.co
     SUPABASE_SERVICE_KEY=<service_role key, chỉ để ở server>
     SUPABASE_BUCKET_PRIVATE=documents
     SUPABASE_BUCKET_PUBLIC=previews
4. Supabase: tạo 2 bucket: documents (Private) và previews (Public).
5. PHP: upload_max_filesize=20M, post_max_size=22M. Nginx: client_max_body_size 22m.
6. Cần có sẵn từ Phần 1: CreditService, NotificationService, model User/UserNotification/CreditTransaction.
7. Migration documents đã có ở bước migration 16 bảng.
8. Chưa có: ảnh xem trước (Phần 4), trang chi tiết /documents/{id} (Phần 5).
