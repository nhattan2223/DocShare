# Gắn gói Phần 4 + AA1/AA2

1. Chép đè app/, routes/, resources/ vào dự án; Dockerfile, .dockerignore, docker/ ở thư mục gốc.
2. Queue: QUEUE_CONNECTION=database; cần bảng jobs, failed_jobs (đã có trong danh sách migration).
3. Kiểm tra GD hỗ trợ WebP:  php -r "var_dump(gd_info()['WebP Support']);"  -> true
4. Kiểm tra lệnh trong container: soffice --version ; pdftoppm -v ; pdfinfo -v
5. Chạy thử local (không Docker): cần cài libreoffice + poppler-utils, rồi  php artisan queue:work --queue=previews,default
6. Trên Render free chỉ có 512 MB RAM: LibreOffice có thể bị OOM; khi đó preview_status = failed và dùng nút "Tạo lại bản xem trước".
