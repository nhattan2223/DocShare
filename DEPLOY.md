# DOCSHARE: HƯỚNG DẪN GHÉP VÀ TRIỂN KHAI

## 1. Ghép các gói vào một dự án Laravel 11

```bash
composer create-project laravel/laravel docshare
cd docshare
composer require laravel/socialite
rm database/migrations/0001_01_01_000000_create_users_table.php   # users của mình có cấu trúc khác
rm -f resources/views/welcome.blade.php
```

Giải nén và chép các gói vào thư mục gốc dự án THEO THỨ TỰ, file trùng tên thì lấy bản của gói sau:
`part2 → part3 → part4 → part5 → part6 → part7 → part8 → part9 → part10 → part11`.
(Mỗi gói là một thư mục con; chép nội dung bên trong nó, không chép chính thư mục `p2`, `p3`, ...). Ngoài ra: `Dockerfile`, `.dockerignore`, `docker/` nằm trong part4; `app/Mail` và `README_GMAIL.md` nằm trong part2.

Các dòng cần sửa tay (các `README_PART*.md` đã được thay bằng danh sách này, `routes/web.php`, `bootstrap/app.php`, `routes/console.php`, `AppServiceProvider.php` đã có bản cuối trong part11):

| File | Việc cần làm |
|---|---|
| `config/app.php` | thêm `'cron_token' => env('CRON_TOKEN'),` |
| `config/mail.php` | trong `mailers` thêm `'gmail' => ['transport' => 'gmail'],` |
| `config/database.php` (mysql) | thêm `'timezone' => '+07:00',` và trong `options`: `PDO::MYSQL_ATTR_SSL_CA => env('DB_SSL_CA', '/etc/ssl/aiven-ca.pem'),` |
| `routes/web.php` | dùng bản của part11 (đã có đủ `require` theo đúng thứ tự) |

## 2. Biến môi trường (.env local và Render)

```env
APP_NAME=Docshare
APP_ENV=production
APP_DEBUG=false
APP_KEY=                      # php artisan key:generate --show
APP_URL=https://<tên-app>.onrender.com
APP_TIMEZONE=Asia/Ho_Chi_Minh
APP_LOCALE=vi

DB_CONNECTION=mysql
DB_HOST= DB_PORT= DB_DATABASE= DB_USERNAME= DB_PASSWORD=     # Aiven
DB_SSL_CA_CONTENT=            # nội dung chứng chỉ CA của Aiven (Render)
DB_SSL_CA=                    # đường dẫn file CA (chỉ khi chạy migrate local)

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

SUPABASE_URL=https://<project>.supabase.co
SUPABASE_SERVICE_KEY=         # service_role key, chỉ ở server
SUPABASE_BUCKET_PRIVATE=documents
SUPABASE_BUCKET_PUBLIC=previews

GOOGLE_CLIENT_ID= GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://<tên-app>.onrender.com/auth/google/callback

MAIL_MAILER=gmail
MAIL_FROM_ADDRESS="<gmail>@gmail.com"
MAIL_FROM_NAME="Docshare"
GMAIL_CLIENT_ID= GMAIL_CLIENT_SECRET= GMAIL_REFRESH_TOKEN=    # xem README_GMAIL.md

CRON_TOKEN=                   # chuỗi ngẫu nhiên dài
ADMIN_EMAIL= ADMIN_PASSWORD=  # CHỈ đặt ở .env local khi chạy seeder
```

## 3. Dựng hệ thống lần đầu

1. **Aiven:** tạo MySQL, tải CA, tạo database. Kiểm tra giới hạn gói miễn phí trên trang Aiven.
2. **Chạy migrate và seeder TỪ MÁY LOCAL** (trỏ `.env` local tới Aiven):
   ```bash
   php artisan migrate --force
   php artisan db:seed --class=AdminSeeder --force
   ```
   Migration gồm 16 bảng + VIEW `v_pending_documents` + bảng framework (cache, jobs, sessions, password_reset_tokens).
3. **Supabase:** bucket `documents` (Private) và `previews` (Public); lấy URL và service_role key.
4. **Google Cloud:** OAuth client cho "Đăng nhập Google" (redirect URI ở trên) và Gmail API cho gửi mail (xem `README_GMAIL.md`; consent screen phải ở "In production" để refresh token không hết hạn sau 7 ngày).
5. **Render:** Web Service từ repo GitHub, chọn Docker, điền biến môi trường, health check path `/up`.
6. **GitHub Actions:** thêm secret `CRON_URL` = `https://<tên-app>.onrender.com/_cron/<CRON_TOKEN>`; workflow nằm ở `.github/workflows/scheduler.yml`.

## 4. Các tác vụ định kỳ (qua /_cron, mỗi 5 phút)

| Tác vụ | Chu kỳ |
|---|---|
| `requests:expire` (đóng yêu cầu hết hạn) | 5 phút |
| `SendUnlockDigestJob` (thông báo tổng hợp mở khóa, cho ngày hôm qua) | 5 phút, idempotent |
| `users:purge-unverified` (xóa tài khoản chưa xác minh sau 30 ngày) | hằng ngày |
| `notifications:purge` (xóa thông báo đã đọc quá 90 ngày) | hằng ngày |
| `offers:purge-rejected-files` (xóa file offer bị từ chối sau 30 ngày) | hằng ngày |

## 5. Kiểm thử thủ công sau khi triển khai

1. Đăng ký thường → nhận email → bấm link → `balance = 20`, có thông báo; bấm lại link không cộng thêm; chưa xác minh thì không đăng nhập được.
2. Đăng nhập Google lần đầu → +20 ngay; dùng email của tài khoản thường bấm Google → báo lỗi, không tạo tài khoản thứ hai.
3. Đăng PDF chọn học phần có sẵn → hiển thị ngay, +2 điểm, có ảnh xem trước. Đăng DOCX và PPTX → có ảnh xem trước (nếu LibreOffice bị thiếu RAM thì dùng nút "Tạo lại").
4. Đăng cùng file lần hai → bị chặn (trùng hash). Đổi đuôi `.pdf` thành `.docx` → bị từ chối.
5. Đăng với học phần chưa có → `pending`; Manager hoặc Admin duyệt (thử gộp khi trùng tên); trường mới thì chỉ Admin duyệt.
6. Hai tài khoản: A đăng, B mở khóa → B −5, A +2; B tải được; B đánh giá; đủ 10 hữu ích thì A +2.
7. Admin gỡ tài liệu → tác giả bị thu hồi tối đa 2 điểm, B mất quyền tải.
8. Bộ sưu tập public: mở `/c/{token}` khi chưa đăng nhập; "Tạo link mới" làm link cũ hết hiệu lực.
9. Yêu cầu tài liệu: tạo → người khác gửi file → chủ chấp nhận (người gửi nhận điểm) → hủy hoặc hết hạn thì offer chưa chấp nhận chuyển `rejected`.
10. Admin/Manager vào `/` bị chuyển về trang quản lý; Manager không xem được tài liệu ngoài trường mình.

## 6. Giới hạn cần nhớ (Render free, 512 MB)

- Web tự ngủ sau khoảng 15 phút không truy cập; lần gọi đầu mất khoảng 1 phút. Lượt ping của GitHub Actions giúp giữ thức nhưng không đảm bảo đúng giờ.
- LibreOffice có thể hết RAM khi chuyển DOCX/PPTX; khi đó `preview_status = failed` và tác giả bấm "Tạo lại bản xem trước".
- Gmail giới hạn khoảng 500 email mỗi ngày với tài khoản miễn phí.
- Repo public mà 60 ngày không có hoạt động thì GitHub tắt lịch chạy; chỉ cần bật lại ở tab Actions.
- Ổ đĩa của Render là tạm thời; file thật nằm ở Supabase, file tạm của job xem trước luôn được dọn.

## 7. Danh sách kiểm tra bảo mật

- `service_role` key của Supabase chỉ ở server, không có trong HTML/JS; file gốc chỉ tải qua signed URL 60 giây sau khi Policy cho phép.
- `APP_DEBUG=false`, không commit `.env`; `/_cron/{token}` dùng `hash_equals` và trả 404 khi sai token.
- Mọi thay đổi điểm đi qua `CreditService` (khóa dòng, idempotency key unique).
- Mọi truy vấn của Manager lấy `university_id` từ tài khoản, truy cập sai phạm vi trả 404.
- Nội dung người dùng nhập luôn xuất bằng `{{ }}` của Blade; lệnh ngoài (`soffice`, `pdftoppm`, `pdfinfo`) chạy bằng mảng tham số.
