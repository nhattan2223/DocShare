# DOCSHARE: TỔNG KẾT TOÀN BỘ DỰ ÁN

Website chia sẻ tài liệu học tập: người dùng đăng tài liệu, dùng **điểm** để mở khóa và tải, đánh giá chất lượng, lưu vào bộ sưu tập, đăng **yêu cầu tài liệu** kèm điểm thưởng. Admin và Manager kiểm duyệt, quản lý danh mục và xem thống kê.

> **Tình trạng:** toàn bộ mã nguồn đã được viết thành các gói `docshare_part2.zip` đến `docshare_part12.zip` (gói 12 bổ sung chức năng cập nhật file tài liệu). Mã PHP đã qua kiểm tra cú pháp và kiểm tra tham chiếu tĩnh (class, route, method). **Chưa được chạy thử trong một dự án Laravel thật.** Mọi chức năng trong yêu cầu đều đã có code.

---

## Mục lục

1. [Tổng quan và vai trò](#1-tổng-quan-và-vai-trò)
2. [Công nghệ sử dụng](#2-công-nghệ-sử-dụng)
3. [Hosting và API bên ngoài](#3-hosting-và-api-bên-ngoài)
4. [Kiến trúc hệ thống](#4-kiến-trúc-hệ-thống)
5. [Cơ sở dữ liệu](#5-cơ-sở-dữ-liệu)
6. [Cơ chế điểm thưởng](#6-cơ-chế-điểm-thưởng)
7. [Chức năng chi tiết](#7-chức-năng-chi-tiết)
8. [Use case](#8-use-case)
9. [Bảng quy tắc nghiệp vụ](#9-bảng-quy-tắc-nghiệp-vụ)
10. [Đồng thời, an toàn dữ liệu và bảo mật](#10-đồng-thời-an-toàn-dữ-liệu-và-bảo-mật)
11. [Tác vụ định kỳ](#11-tác-vụ-định-kỳ)
12. [Cấu trúc mã nguồn](#12-cấu-trúc-mã-nguồn)
13. [Triển khai và vận hành](#13-triển-khai-và-vận-hành)
14. [Cập nhật file, giới hạn và rủi ro](#14-cập-nhật-file-giới-hạn-và-rủi-ro)
15. [Các quyết định thiết kế đã chốt](#15-các-quyết-định-thiết-kế-đã-chốt)
16. [Thuật ngữ](#16-thuật-ngữ)

---

## 1. Tổng quan và vai trò

Hệ thống có ba phân hệ, tương ứng ba vai trò (`users.role`):

| Vai trò | Giao diện | Làm được gì |
|---|---|---|
| **Khách** (chưa đăng nhập) | Giao diện sinh viên, chỉ đọc | Xem trang chủ, tìm kiếm, lọc, xem chi tiết và ảnh xem trước 2 trang, xem bộ sưu tập công khai. Không mở khóa, không đánh giá |
| **User** (sinh viên) | Giao diện sinh viên | Đăng tài liệu, mở khóa và tải, đánh giá, bộ sưu tập, yêu cầu tài liệu, thông báo, trang cá nhân với điểm |
| **Manager** | Giao diện quản lý, riêng một trường | Duyệt hoặc từ chối tài liệu của trường mình, CRUD và bật/tắt học phần của trường mình, xem lịch sử duyệt, xem thống kê của trường |
| **Admin** | Giao diện quản lý, toàn hệ thống | CRUD trường, môn chung, học phần, quản lý tài khoản (tạo Manager, khóa/mở khóa), duyệt và gộp trường/học phần mới, từ chối, gỡ, xóa tài liệu, sửa tiêu đề/mô tả, xóa nhận xét, thống kê toàn hệ thống |

Quy ước giao diện:
- Admin và Manager **không** có chức năng đăng tài liệu, chia sẻ, bộ sưu tập, yêu cầu tài liệu, chuông thông báo hay điểm. Họ vào khu vực sinh viên sẽ bị chuyển về `/admin` hoặc `/manager`.
- Một email chỉ có **một** tài khoản. Tài khoản đăng ký thường và tài khoản Google với cùng email **không** được liên kết, không tạo hai tài khoản.

---

## 2. Công nghệ sử dụng

| Lớp | Công nghệ | Ghi chú |
|---|---|---|
| Ngôn ngữ, framework | PHP 8.3, **Laravel 11** | Kiến trúc MVC cộng thêm lớp **Service** cho nghiệp vụ |
| Cơ sở dữ liệu | **MySQL** (Aiven), InnoDB, `utf8mb4_unicode_ci` | Collation không phân biệt hoa/thường và dấu: "Bách" = "bach" |
| Giao diện | Blade, **Bootstrap 5.3.3**, Bootstrap Icons 1.11.3 | Nạp từ CDN jsDelivr; chế độ tối tự đổi theo thiết bị (`data-bs-theme`) |
| Biểu đồ | **Chart.js 4.4.3** | Vẽ bằng canvas, nạp từ CDN |
| Phông chữ | Be Vietnam Pro (Google Fonts) | |
| Xác thực | Session, `MustVerifyEmail`, **Laravel Socialite** (Google) | Session lưu trong DB |
| Hàng đợi | Queue driver `database`, worker chạy bằng Supervisor | Queue `previews` (xem trước) và `default` (email, digest) |
| Cache, khóa | Cache driver `database` (`cache`, `cache_locks`) | `Cache::lock` chống trùng và chống vượt giới hạn |
| Lưu file | **Supabase Storage** qua REST API | 2 bucket: `documents` (private), `previews` (public) |
| Gửi email | **Gmail API** (OAuth refresh token) | Transport tự viết `GmailApiTransport`, không dùng SMTP |
| Kiểm tra file | `finfo`, `ZipArchive`, `hash_file('sha256')` | Kiểm tra định dạng **thật**, không tin đuôi file |
| Xem trước | **LibreOffice** headless, `pdfinfo` và `pdftoppm` (poppler-utils), thư viện **GD** (WebP) | Chạy lệnh ngoài bằng `Symfony\Process` với mảng tham số |
| Đóng gói | **Docker** (một container: nginx + php-fpm + queue worker) | Dưới Supervisor |
| Hosting | **Render** (Web Service, gói miễn phí) | RAM 512 MB |
| Lịch chạy nền | **GitHub Actions** cron mỗi 5 phút gọi `/_cron/{token}` | Render free không có Cron Job |
| Kiểm thử tự động | Chưa có | Xem mục 14 |

---

## 3. Hosting và API bên ngoài

### 3.1. Dịch vụ bên ngoài

| Dịch vụ | Dùng để | Điểm cần nhớ |
|---|---|---|
| **Render** | Chạy ứng dụng (Docker) | Web tự ngủ sau khoảng 15 phút không truy cập; RAM 512 MB; ổ đĩa tạm thời |
| **Aiven** | MySQL | Bắt buộc kết nối SSL (CA certificate); kiểm tra giới hạn gói miễn phí |
| **Supabase Storage** | Lưu file gốc (private) và ảnh xem trước (public) | Chỉ truy cập từ server bằng `service_role` key |
| **Google Cloud** | OAuth đăng nhập Google và Gmail API | Consent screen phải ở "In production" để refresh token không hết hạn sau 7 ngày |
| **GitHub Actions** | Kích hoạt Scheduler mỗi 5 phút | Không đảm bảo đúng giờ; repo public 60 ngày không hoạt động thì bị tắt lịch |
| **jsDelivr, Google Fonts** | CDN cho Bootstrap, Chart.js, phông chữ | |

### 3.2. API bên ngoài được gọi

| API | Endpoint | Mục đích |
|---|---|---|
| Supabase Storage | `POST /storage/v1/object/{bucket}/{path}` | Upload file (gửi theo luồng, header `x-upsert: false`) |
| | `DELETE /storage/v1/object/{bucket}/{path}` | Xóa file |
| | `POST /storage/v1/object/sign/{bucket}/{path}` body `{expiresIn}` | Tạo link tải tạm thời cho bucket private (60 giây; 120 giây cho job xem trước) |
| | `GET /storage/v1/object/public/{bucket}/{path}` | Hiển thị ảnh xem trước (bucket public) |
| Google OAuth | Socialite driver `google` | Đăng nhập, đăng ký bằng Google |
| Google OAuth token | `POST https://oauth2.googleapis.com/token` | Đổi refresh token lấy access token để gửi mail |
| Gmail API | `POST https://gmail.googleapis.com/gmail/v1/users/me/messages/send` body `{raw}` | Gửi email xác minh, đặt lại mật khẩu |

Hạn mức Gmail: khoảng 500 email mỗi ngày với tài khoản miễn phí. Email chỉ gửi được từ đúng tài khoản Gmail đã cấp quyền.

---

## 4. Kiến trúc hệ thống

```
Trình duyệt ──HTTPS──► Render (1 container Docker)
                         ├─ nginx ─► php-fpm (2 tiến trình) ─► Laravel (Controller ─► Service ─► Model)
                         └─ queue worker (1 tiến trình)  ◄── bảng jobs
                                  │
        ┌─────────────────────────┼───────────────────────────────┐
        ▼                         ▼                               ▼
   Aiven MySQL            Supabase Storage                 Google (OAuth, Gmail API)
 (dữ liệu, queue,     documents (private) / previews (public)
  cache, session)

GitHub Actions ──mỗi 5 phút──► GET /_cron/{token} ──► php artisan schedule:run
```

Luồng một yêu cầu: **Route → Middleware** (`auth`, `verified`, `role`, `student`, `EnsureActive`, `throttle`) **→ Controller** (kiểm tra đầu vào, gọi Policy) **→ Service** (nghiệp vụ, transaction, khóa dòng) **→ Model/DB**, rồi trả về view Blade.

Quy tắc phân lớp:
- Controller mỏng: validate, phân quyền, gọi Service, trả view hoặc chuyển hướng.
- **Mọi thay đổi `users.balance` chỉ đi qua `CreditService`.**
- Mọi lệnh ngoài (`soffice`, `pdftoppm`, `pdfinfo`) chạy bằng mảng tham số, không ghép chuỗi shell.

---

## 5. Cơ sở dữ liệu

**16 bảng của ERD cộng một VIEW**, và các bảng của framework (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`). Toàn bộ nằm trong migration `2026_01_01_000001_create_docshare_tables.php` và `..._000020_create_v_pending_documents_view.php`.

### 5.1. Sơ đồ quan hệ

```mermaid
erDiagram
    universities ||--o{ courses : "có"
    subjects ||--o{ courses : "gom nhóm"
    universities ||--o{ users : "Manager thuộc"
    users ||--o{ documents : "đăng"
    universities ||--o{ documents : "thuộc"
    courses ||--o{ documents : "thuộc"
    documents ||--o{ unlocks : "được mở khóa"
    users ||--o{ unlocks : "mở khóa"
    documents ||--o{ document_previews : "có ảnh"
    documents ||--o{ document_ratings : "được đánh giá"
    documents ||--o{ document_views : "được xem"
    users ||--o{ collections : "sở hữu"
    collections ||--o{ collection_documents : "chứa"
    documents ||--o{ collection_documents : "nằm trong"
    users ||--o{ notifications : "nhận"
    users ||--o{ audit_logs : "thực hiện"
    users ||--o{ document_requests : "đăng yêu cầu"
    document_requests ||--o{ request_offers : "nhận file"
    users ||--o{ request_offers : "gửi"
    users ||--o{ credit_transactions : "có giao dịch"
```

### 5.2. Mô tả từng bảng

**Danh mục học thuật**

| Bảng | Cột chính | Ràng buộc và ghi chú |
|---|---|---|
| `universities` | `name`, `short_name`, `status` (`active`/`inactive`) | `name` unique, `short_name` unique (cho phép NULL). Có học phần, tài liệu hoặc user thì không xóa được, chỉ `inactive` |
| `subjects` (môn học chung) | `name` | `name` unique. Còn học phần thì không xóa được |
| `courses` (học phần) | `university_id`, `subject_id`, `code`, `name`, `status` | Unique `(university_id, name)`; hai FK `restrictOnDelete`. Có tài liệu thì không xóa, chỉ `inactive` |

**Người dùng và tài liệu**

| Bảng | Cột chính | Ràng buộc và ghi chú |
|---|---|---|
| `users` | `name`, `email`, `password`, `google_id`, `role`, `university_id`, `balance`, `status` (`active`/`locked`), `email_verified_at` | `email` unique, `google_id` unique. `password` NULL cho tài khoản Google. `university_id` chỉ dùng cho Manager. `balance` là `INT UNSIGNED` nên không âm |
| `documents` | `user_id`, `university_id`, `course_id` (cả hai cho phép NULL), `custom_university_name`, `custom_course_name`, `title`, `description`, `status` (`pending`/`approved`/`rejected`/`removed`), các cột duyệt và gỡ, `file_path`, `original_name`, `extension`, `mime_type`, `file_size`, `file_hash`, `page_count`, `preview_status`, `view_count`, `unlock_count`, `helpful_count`, `unhelpful_count`, `quality_score` | Index thường trên `file_hash` (không unique); index `(status, course_id)`, `(status, university_id)`, `(user_id, created_at)` |
| `unlocks` | `user_id`, `document_id`, `points_spent` | Unique `(user_id, document_id)`: mỗi người mở khóa một tài liệu **một lần** |
| `document_previews` | `document_id`, `page_number`, `image_path` | Unique `(document_id, page_number)` |
| `document_ratings` | `document_id`, `user_id`, `is_helpful`, `review_text` | Unique `(document_id, user_id)`: mỗi người một đánh giá |
| `document_views` | `document_id`, `user_id` | Unique `(document_id, user_id)`: mỗi người đếm một lần |

**Bộ sưu tập, thông báo, nhật ký**

| Bảng | Cột chính | Ghi chú |
|---|---|---|
| `collections` | `user_id`, `name`, `description`, `visibility` (`private`/`public`), `share_token CHAR(32)` | `share_token` unique, NOT NULL, sinh ngay khi tạo |
| `collection_documents` | `collection_id`, `document_id` | Khóa chính kép; cả hai FK `cascadeOnDelete` |
| `notifications` | `user_id`, `type`, `title`, `message`, `data` (JSON, có `url`), `read_at` | Index `(user_id, read_at, created_at)`. Model đặt tên `UserNotification` |
| `audit_logs` | `actor_id`, `action`, `target_type`, `target_id`, `detail` (JSON) | Ghi các thao tác quan trọng của Admin và Manager |

**Điểm và yêu cầu tài liệu**

| Bảng | Cột chính | Ghi chú |
|---|---|---|
| `credit_transactions` | `user_id`, `amount` (có dấu), `balance_after`, `type`, `reference_type`, `reference_id`, `note`, `idempotency_key`, `created_by` | `idempotency_key` **unique**. `type`: `signup_bonus`, `document_approved`, `unlock_spend`, `unlock_earn`, `helpful_bonus`, `revoke`, `request_reward`. `reference_id` không có FK vì trỏ tới nhiều bảng |
| `document_requests` | `user_id`, `title`, `description`, `reward_points` (1 đến 10), `status` (`open`/`cancelled`/`expired`), `expires_at`, `closed_at` | Không có `fulfilled`: yêu cầu vẫn mở sau khi chấp nhận file |
| `request_offers` | `request_id`, `user_id`, `file_path`, `original_name`, `extension`, `mime_type`, `file_size`, `file_hash`, `note`, `status` (`pending`/`accepted`/`rejected`), `reject_reason`, `decided_at` | `file_path = ''` nghĩa là file đã bị dọn sau 30 ngày |

**VIEW `v_pending_documents`:** tài liệu `status = 'pending'` kèm cột tính `reviewer_role` = `admin` nếu `university_id IS NULL`, ngược lại `manager`. Chỉ dùng để **liệt kê** hàng chờ; mọi thao tác ghi đi qua model `Document`.

### 5.3. Thay đổi so với ERD gốc

| Bảng | Thay đổi |
|---|---|
| `users` | Thêm `google_id`; `password` cho phép NULL |
| `universities` | Thêm `status`; `short_name` unique |
| `courses` | Thêm `status` |
| `documents` | `university_id`, `course_id` cho phép NULL; thêm index `file_hash` và `(status, university_id)` |
| `document_previews` | Thêm unique `(document_id, page_number)` |
| `document_views` | Thêm unique `(document_id, user_id)` |
| `collections` | `visibility` chỉ còn `private`, `public` |
| `collection_documents` | `document_id` có `cascadeOnDelete` |
| `document_requests` | Bỏ `course_id`; `status` còn `open`, `cancelled`, `expired` |
| `request_offers` | Bỏ `accepted_marker`; thêm `file_hash`; `status` còn `pending`, `accepted`, `rejected` |

### 5.4. Giải thích `file_hash`

Là "dấu vân tay" SHA-256 (64 ký tự hex) của **nội dung** file. Hai file giống nhau từng byte thì hash giống nhau; đổi tên file không đổi hash; mở ra lưu lại hoặc đổi định dạng thì hash đổi.

- **Chống đăng trùng:** đăng tài liệu được +2 điểm, nên không cho đăng lại cùng một file. Chỉ so với tài liệu `pending` và `approved`; file đã `rejected` hoặc `removed` thì đăng lại được.
- **Không unique ở DB** vì unique sẽ chặn nhầm file `rejected`. Chống trùng làm trong code, dưới `Cache::lock` theo hash.
- Với `request_offers`, hash dùng để chặn gửi trùng file trong cùng một yêu cầu (chỉ so với offer `pending` và `accepted`).
- Hạn chế: chỉ bắt được file **giống từng byte**; đổi một khoảng trắng rồi lưu lại là hash khác.

---

## 6. Cơ chế điểm thưởng

### 6.1. Thu và chi

| Sự kiện | Điểm | `type` | `idempotency_key` |
|---|---|---|---|
| Đăng ký (sau khi xác minh email; đăng ký Google thì ngay) | +20 | `signup_bonus` | `signup:{userId}` |
| Tài liệu được duyệt, hoặc đăng vào học phần có sẵn (duyệt ngay) | +2 cho tác giả | `document_approved` | `doc_approved:{docId}` |
| Mở khóa tài liệu | −5 người mở | `unlock_spend` | `unlock_spend:{unlockId}` |
| Có người mở khóa (mỗi người tính một lần) | +2 cho tác giả | `unlock_earn` | `unlock_earn:{unlockId}` |
| Mỗi 10 lượt đánh giá "hữu ích" | +2 cho tác giả | `helpful_bonus` | `helpful_bonus:{docId}:{mốc}` |
| File trong yêu cầu được chấp nhận | +điểm thưởng của yêu cầu cho **người gửi**; người đăng không mất điểm | `request_reward` | `request_offer:{offerId}` |
| Gỡ hoặc xóa tài liệu từng được +2 | trừ `min(2, balance)` | `revoke` | `revoke:{docId}` |

### 6.2. `CreditService::apply(...)`

1. Nếu `idempotency_key` đã tồn tại thì bỏ qua (trả `null`).
2. Trong một transaction, khóa dòng user (`lockForUpdate`), kiểm tra lại key.
3. Tính số dư mới. Nếu âm: ném `InsufficientCreditException`, hoặc với `clampToZero` (thu hồi) thì chỉ trừ phần còn lại để về 0.
4. Cập nhật `users.balance`, ghi `credit_transactions` với `amount` thực tế và `balance_after`.
5. Nếu hai request cùng lọt qua, unique index là chốt chặn cuối: bắt lỗi `23000` và coi như đã xử lý.

Hệ quả: bấm hai lần, job chạy lại, đổi ý đánh giá qua lại đều **không bao giờ cộng hoặc trừ trùng**, và sổ giao dịch luôn khớp số dư.

---

## 7. Chức năng chi tiết

### 7.1. Tài khoản

- **Đăng ký thường:** form tên, email, mật khẩu (tối thiểu 8). Tạo tài khoản chưa xác minh, gửi email xác minh qua queue. **Chưa +20 điểm.**
- **Xác minh email:** link có chữ ký, hạn 60 phút, không cần đăng nhập. Xác minh xong mới +20 và có thông báo. Bấm lại link không cộng lại. Có nút "Gửi lại" (giới hạn 3 lần mỗi 10 phút, luôn trả cùng một thông báo để không lộ email nào đã đăng ký).
- **Đăng nhập:** theo thứ tự kiểm tra: tài khoản Google (báo dùng nút Google), sai mật khẩu, chưa xác minh email (chặn), bị khóa (chặn). Giới hạn 5 lần mỗi phút. Chuyển hướng theo vai trò.
- **Google:** lần đầu tạo tài khoản, đã xác minh sẵn, **+20 ngay**. Email trùng tài khoản thường thì báo lỗi, không liên kết.
- **Quên mật khẩu:** cơ chế Laravel; tài khoản Google nhận thông báo dùng nút Google.
- **Trang cá nhân:** thông tin cá nhân, số điểm và lịch sử điểm (phân trang).
- **Dọn dẹp:** tài khoản đăng ký thường không xác minh sau 30 ngày bị xóa tự động.

### 7.2. Đăng tài liệu và kiểm tra file

Form có 3 chế độ chọn trường và học phần:

| Chế độ | Người dùng nhập | Kết quả |
|---|---|---|
| **A. Có sẵn** | Chọn trường và học phần trong danh sách | `approved` ngay, +2 điểm, có thông báo |
| **B. Học phần chưa có** | Chọn trường, gõ tên học phần | `pending`, ẩn; Manager của trường hoặc Admin duyệt |
| **C. Trường chưa có** | Gõ tên trường và tên học phần | `pending`, ẩn; **chỉ Admin** duyệt |

Danh sách chọn chỉ có trường `active` và học phần `active` (thuộc trường `active`). Server kiểm tra lại, không tin dữ liệu từ trình duyệt.

**Kiểm tra file (`FileInspector`):**
1. Dung lượng ≤ 20 MB (cũng chặn ở nginx và PHP).
2. Đuôi `pdf`, `docx`, `pptx`.
3. **Định dạng thật:** PDF bắt đầu bằng `%PDF-` và `finfo` trả `application/pdf`. DOCX/PPTX mở như file zip: phải có `[Content_Types].xml` cùng `word/document.xml` hoặc `ppt/presentation.xml`; giới hạn 5.000 entry và 200 MB giải nén (chặn zip bomb).
4. Đuôi phải khớp loại thật (PDF đổi tên thành `.docx` bị từ chối).
5. Tính SHA-256.

**Luồng tạo (`DocumentUploadService`):** kiểm tra file → khóa theo user (giới hạn 5 tài liệu mỗi ngày dương lịch giờ Việt Nam, tính cả `rejected`/`removed`) → khóa theo hash (chặn trùng) → upload lên bucket private (`{userId}/{uuid}.{ext}`) → transaction tạo bản ghi, nếu duyệt ngay thì cộng +2 → xóa file nếu DB lỗi (không để file mồ côi) → gửi thông báo → đẩy job xem trước.

### 7.3. Ảnh xem trước (job nền)

`GeneratePreviewJob` → `PreviewService`:
1. Tải file gốc về thư mục tạm.
2. DOCX/PPTX chuyển sang PDF bằng LibreOffice (profile riêng cho mỗi job); PDF bỏ qua bước này.
3. `pdfinfo` lấy số trang; `pdftoppm` tách tối đa 2 trang đầu, rộng 800 px.
4. GD đổi PNG sang WebP chất lượng 75.
5. Upload vào bucket public `previews/{uuid}/{trang}.webp`; thay toàn bộ dòng `document_previews` cũ trong một transaction, rồi xóa ảnh cũ.
6. `preview_status = ready`. Luôn dọn file tạm.

Thử tối đa 3 lần (chờ 30 giây, rồi 120 giây); sau lần cuối `preview_status = failed`. Khi `failed`, tài liệu **vẫn hiển thị và vẫn mở khóa được**; tác giả (hoặc Admin) có nút "Tạo lại bản xem trước". Thư mục UUID ngẫu nhiên làm URL ảnh không đoán được.

### 7.4. Tìm kiếm, lọc, trang chi tiết

- **Danh sách `/documents`** (khách xem được): chỉ tài liệu `approved`; lọc theo trường, học phần (AJAX theo trường), môn chung; từ khóa với phạm vi **Tất cả / Tài liệu / Học phần**; sắp xếp "Uy tín cao nhất" hoặc "Mới nhất"; 12 tài liệu mỗi trang. Ô lọc hiện cả trường và học phần ngừng hoạt động (tài liệu của chúng vẫn xem được). Ký tự `%`, `_` do người dùng nhập được escape.
- **Trang chi tiết:** tiêu đề, mô tả, **tên tác giả**, trường, học phần, môn chung, định dạng, dung lượng, số trang, các bộ đếm, ảnh xem trước 2 trang (tự tải lại khi đang tạo), nhận xét. Khu vực nút theo người xem:

| Người xem | Hiển thị |
|---|---|
| Khách | "Đăng nhập để mở khóa" |
| Tác giả | Tải xuống (không mở khóa, không đánh giá) |
| Đã mở khóa | Tải xuống và khu vực đánh giá |
| Chưa mở khóa, đủ điểm | Mở khóa (−5 điểm) |
| Chưa mở khóa, thiếu điểm | Nút bị khóa kèm số điểm còn thiếu |

- **Quyền xem:** `approved` ai cũng xem; trạng thái khác chỉ tác giả (người khác nhận **404**, không lộ sự tồn tại).
- **Lượt xem:** mỗi user một lần nhờ unique `(document_id, user_id)` và `INSERT IGNORE`; **chỉ role `user`**, không tính khách, tác giả, Admin, Manager.

### 7.5. Mở khóa và tải

`UnlockService` trong **một transaction**: khóa dòng tài liệu → kiểm tra `approved`, không phải tác giả, chưa mở khóa → khóa hai user theo thứ tự id tăng dần (tránh deadlock) → tạo `unlocks` → trừ 5 của người mở (thiếu điểm thì rollback toàn bộ) → cộng 2 cho tác giả → tăng `unlock_count` → tính lại điểm uy tín → xóa cache gợi ý của người mở.

**Tải file:** `DocumentPolicy::download` cho phép tác giả (mọi trạng thái), Admin, Manager của đúng trường, hoặc người đã mở khóa khi tài liệu còn `approved`. Cho phép thì tạo signed URL 60 giây rồi chuyển hướng; `file_path` không bao giờ hiện ra giao diện. Tài liệu bị gỡ thì người đã mở khóa mất quyền tải và **không được hoàn điểm**.

### 7.6. Đánh giá

- Chỉ người đã mở khóa (nên tác giả không đánh giá được), tài liệu còn `approved`. Đổi ý thì cập nhật lại. Nhận xét tối đa 500 ký tự, hiển thị công khai kèm tên người đánh giá (chỉ hiện các đánh giá có nội dung nhận xét).
- `helpful_count`, `unhelpful_count` được **đếm lại từ dữ liệu gốc** mỗi lần, không cộng dồn nên không lệch.
- Thưởng +2 cho tác giả ở mỗi mốc 10 lượt hữu ích; key theo mốc nên đổi ý qua lại không cộng lặp.
- Người dùng xóa được đánh giá của mình (rồi đánh giá lại được); Admin xóa nhận xét vi phạm và ghi `audit_logs`. Xóa đánh giá **không** thu hồi điểm đã thưởng.

### 7.7. Điểm uy tín và gợi ý trang chủ

**Điểm uy tín** (`quality_score`, thang 100), tính lại khi có lượt xem mới, mở khóa hoặc đánh giá:

```
tỷ lệ hữu ích = helpful / (helpful + unhelpful)         (0 nếu chưa có đánh giá)
tỷ lệ mở khóa = min(unlock_count / view_count, 1)       (0 nếu chưa có lượt xem)
quality_score = 100 × (0,6 × tỷ lệ hữu ích + 0,4 × tỷ lệ mở khóa)
```

Tài liệu chưa có đánh giá tối đa 40 điểm (giữ đúng công thức đã chốt).

**Gợi ý "Gợi ý cho bạn"** (`RecommendationService`):
1. Lấy tối đa 4 môn chung người dùng mở khóa nhiều nhất (đồng hạng thì môn mở khóa gần nhất trước; tài liệu đã bị gỡ không tính).
2. Chia 10 suất: 4 môn → 5-2-2-1; 3 môn → 6-3-1; 2 môn → 7-3; 1 môn → 10.
3. Trong mỗi môn lấy tài liệu `approved` có điểm uy tín cao nhất, loại tài liệu đã mở khóa và tài liệu của chính mình.
4. Môn không đủ tài liệu thì bù từ top `quality_score` toàn hệ thống.
5. Người dùng mới, khách: top 10 `quality_score` toàn hệ thống (người dùng mới vẫn loại bài của mình).
6. Cache danh sách id 5 phút cho mỗi user; xóa ngay khi vừa mở khóa.

### 7.8. Tài liệu của tác giả

Trang "Tài liệu đã tải lên" (trên thanh điều hướng) liệt kê mọi trạng thái kèm lý do bị từ chối hoặc gỡ, cho tải lại không cần mở khóa. Tác giả có thể:
- **Sửa tiêu đề và mô tả** (trừ tài liệu đã gỡ).
- **Xóa** tài liệu `pending` hoặc `rejected` chưa có người mở khóa (không thu hồi điểm vì chưa từng được +2; có ghi `audit_logs`).
- **Tạo lại bản xem trước** khi `failed`.
- **Cập nhật file** (chỉ tài liệu `approved`):
  - Có thể **đổi loại file** (ví dụ PDF sang DOCX), **không cần duyệt lại**, không giới hạn số lần, không tính vào giới hạn 5 tài liệu mỗi ngày, không cộng điểm.
  - File mới được kiểm tra như khi đăng. Hash trùng chính file hiện tại thì báo "không thay đổi"; trùng tài liệu **khác** đang `pending`/`approved` thì chặn.
  - Hệ thống upload file mới lên đường dẫn mới, cập nhật bản ghi (giữ nguyên `status`, điểm uy tín, bộ đếm, đánh giá), **xóa ngay ảnh xem trước cũ** (trong lúc chờ hiện "Đang tạo bản xem trước"), rồi xóa file cũ sau khi commit và đẩy job sinh ảnh mới.
  - Gửi thông báo `document_updated` cho **mọi người đã mở khóa** (chèn hàng loạt theo lô 200). Họ tải bản mới **không mất thêm điểm** vì quyền tải dựa trên bảng `unlocks`.
  - Job xem trước mang theo `file_hash`; nếu tác giả thay file lần nữa trong lúc job cũ còn chạy thì job cũ tự bỏ qua.

### 7.9. Bộ sưu tập

- Tối đa **20 bộ sưu tập** mỗi người và **200 tài liệu** mỗi bộ sưu tập (kiểm tra trong transaction có khóa).
- Chế độ `private` (chỉ chủ sở hữu) hoặc `public` (ai có link `/c/{share_token}` cũng xem, kể cả khách). Đổi chế độ **giữ token cũ**; nút "Tạo link mới" thu hồi link cũ.
- Thêm được cả tài liệu chưa mở khóa (chỉ để đánh dấu), nhưng phải đang `approved`. Trang công khai chỉ hiện tài liệu `approved` và **không cho tải**. Chủ sở hữu vẫn thấy tài liệu đã bị gỡ (có nhãn) để tự bớt đi.
- Trang `/users/{id}/collections` liệt kê các bộ sưu tập công khai của một người dùng.

### 7.10. Thông báo

Chuông ở thanh trên hiện số chưa đọc (cập nhật khi tải trang). Trang `/notifications` phân trang 20; bấm vào thông báo thì đánh dấu đã đọc và chuyển tới đường dẫn **nội bộ** (chỉ chấp nhận `/...` hoặc cùng host); có "Đánh dấu tất cả đã đọc". Thông báo đã đọc quá 90 ngày bị dọn hằng ngày.

| `type` | Khi nào | Gửi |
|---|---|---|
| `signup_bonus` | Nhận +20 điểm đăng ký | Ngay |
| `document_approved` | Tài liệu được duyệt (kèm +2 điểm, gộp một thông báo) | Ngay |
| `document_rejected`, `document_removed`, `document_deleted` | Bị từ chối, gỡ, xóa hẳn (kèm lý do) | Ngay |
| `document_updated` | Tác giả cập nhật file; gửi cho mọi người đã mở khóa | Ngay |
| `helpful_bonus` | Đạt mốc 10 lượt hữu ích | Ngay |
| `unlock_digest` | Có lượt mở khóa trong ngày hôm qua | **Gộp mỗi ngày** |
| `request_offer_received` | Có file gửi cho yêu cầu của mình | Ngay |
| `offer_accepted` | File được chấp nhận (kèm điểm thưởng, gộp) | Ngay |
| `offer_rejected` | Chủ yêu cầu bấm từ chối | Ngay |

Không thông báo khi yêu cầu bị hủy hoặc hết hạn, và không thông báo "sắp hết hạn" (thay bằng đồng hồ đếm ngược).

### 7.11. Yêu cầu tài liệu

- **Tạo:** tiêu đề, mô tả (≤ 2.000 ký tự), điểm thưởng 1 đến 10, thời hạn từ 1 giờ đến 30 ngày. Người đăng **không bị trừ điểm**. Không có chức năng sửa; chỉ hủy và tạo lại.
- **Gửi file:** người khác gửi một hoặc nhiều file (PDF/DOCX/PPTX ≤ 20 MB, kiểm tra như đăng tài liệu); lưu ở bucket private `offers/{requestId}/...`. Mỗi người tối đa **5 file** cho một yêu cầu (đếm cả file bị từ chối); chặn gửi trùng hash với offer `pending` hoặc `accepted`. File **chỉ chủ yêu cầu và chính người gửi** thấy.
- **Chủ yêu cầu xử lý:**
  - **Chấp nhận:** người gửi nhận điểm thưởng do hệ thống cấp; yêu cầu **vẫn mở**, không giới hạn số file được chấp nhận. File được chấp nhận chỉ phục vụ người đăng, không thành tài liệu công khai và không được +2 điểm đăng tài liệu.
  - **Từ chối:** lý do tùy chọn.
- **Người gửi** xóa được file đang `pending` (xóa hẳn bản ghi và file).
- **Hủy** hoặc **hết hạn:** các offer chưa `accepted` tự chuyển `rejected`. Hết hạn thì **luôn** chuyển `expired`, kể cả khi đã có file được chấp nhận. Việc gửi và chấp nhận còn tự kiểm tra `expires_at`, không phụ thuộc Scheduler.
- **Hiển thị:** danh sách chung chỉ có yêu cầu đang mở; "Yêu cầu của tôi" có mọi trạng thái; người khác mở yêu cầu đã đóng nhận 404. Có **đồng hồ đếm ngược** trên danh sách và trang chi tiết.
- **Dọn file:** file của offer `rejected` bị xóa sau 30 ngày (giữ bản ghi); file đã chấp nhận không bao giờ bị xóa.

### 7.12. Phân hệ Manager

- Mỗi Manager gắn một trường do Admin chọn lúc tạo; **không đổi trường** sau đó (muốn đổi thì khóa và tạo tài khoản mới). Một trường có thể có nhiều Manager. Manager của trường `inactive` vẫn làm việc bình thường.
- **Duyệt tài liệu `pending`** thuộc trường mình (chế độ B): xem ảnh xem trước, tải file gốc, duyệt hoặc từ chối.
- **CRUD học phần** của trường mình: gán mỗi học phần vào một môn chung; xóa bị chặn nếu có tài liệu; có nút ngừng hoạt động và kích hoạt lại; mọi truy vấn lọc theo `university_id` lấy từ tài khoản (học phần của trường khác trả 404).
- **Lịch sử duyệt:** tài liệu đã duyệt, bị từ chối hoặc bị gỡ của trường mình.
- **Thống kê của trường** (mục 7.14).

### 7.13. Phân hệ Admin

- **CRUD trường, môn chung, học phần** (form sửa không có ô `status`; trạng thái đổi qua nút riêng để luôn ghi `audit_logs`). Học phần đã có tài liệu thì không đổi được trường; đổi môn chung thì được. Form tạo học phần chỉ liệt kê trường `active`.
- **Quản lý tài khoản:** danh sách có tìm kiếm và lọc; **tạo Manager** (mật khẩu tạm do Admin nhập, coi như đã xác minh, không +20 điểm); **khóa/mở khóa** mọi tài khoản trừ chính mình (khóa thì xóa luôn các phiên đăng nhập đang mở); đổi mật khẩu tự nguyện.
- **Duyệt tài liệu:** hàng chờ lọc theo `reviewer_role`. Người duyệt được **sửa tên** trường/học phần trước khi lưu. Tên trùng thì **gộp tự động** (so khớp không phân biệt hoa/thường và dấu; kể cả học phần `inactive`); không trùng thì tạo mới (học phần mới bắt buộc chọn môn chung). Trường `inactive` thì **chặn duyệt** nhưng vẫn từ chối được.
- **Gỡ tài liệu** (chỉ `approved`): thu hồi `min(2, balance)` nếu từng được +2, không hoàn 5 điểm, ghi `audit_logs`, gửi thông báo.
- **Xóa hẳn tài liệu:** chỉ khi chưa có `unlocks`; thu hồi tương tự; xóa file sau khi commit. Đã có người mở khóa thì chỉ gỡ được.
- **Sửa tiêu đề/mô tả** khi người dùng liên hệ ngoài hệ thống (ghi `audit_logs`); **xóa nhận xét** vi phạm.
- **Danh sách tài liệu:** mọi trạng thái, lọc theo trạng thái, trường, tiêu đề.

### 7.14. Thống kê

Dữ liệu gộp ngay trong MySQL, cache 10 phút, có nút "Làm mới".

| Phân hệ | Nội dung |
|---|---|
| Admin | 4 biểu đồ: tài liệu theo trường (top 10); tài liệu theo môn chung (top 10); người dùng mới theo tuần ISO (12 tuần, tuần trống điền 0); tài liệu mở khóa nhiều nhất (top 10). Thẻ số: **tổng điểm lưu thông** = `SUM(users.balance)` |
| Manager (chỉ trường mình) | 4 biểu đồ: tài liệu mở khóa nhiều nhất của trường; tài liệu theo học phần; tài liệu theo môn chung; học phần có nhiều lượt mở khóa nhất. 3 thẻ số: tài liệu đang hiển thị, tổng lượt mở khóa, đang chờ duyệt |

Hệ thống không có cột đếm lượt tải riêng: **`unlock_count` được dùng làm số lượt tải**.

---

## 8. Use case

### 8.1. Danh sách use case

**Khách và đăng nhập**

| ID | Tên | Tác nhân |
|---|---|---|
| UC01 | Xem trang chủ (gợi ý nổi bật, tài liệu mới) | Khách, User |
| UC02 | Tìm kiếm và lọc tài liệu | Khách, User |
| UC03 | Xem chi tiết tài liệu và ảnh xem trước | Khách, User |
| UC04 | Xem bộ sưu tập công khai | Khách, User |
| UC05 | Đăng ký tài khoản | Khách |
| UC06 | Xác minh email | Khách |
| UC07 | Đăng nhập | Khách |
| UC08 | Đăng nhập, đăng ký bằng Google | Khách |
| UC09 | Quên và đặt lại mật khẩu | Khách |

**User**

| ID | Tên |
|---|---|
| UC10 | Xem trang cá nhân, điểm và lịch sử điểm |
| UC11 | Đăng tài liệu (3 chế độ) |
| UC12 | Xem tài liệu đã tải lên và tải lại |
| UC13 | Sửa tiêu đề, mô tả tài liệu của mình |
| UC14 | Xóa tài liệu `pending`/`rejected` của mình |
| UC15 | Tạo lại bản xem trước |
| UC15b (UC70) | Cập nhật file tài liệu đã duyệt |
| UC16 | Mở khóa tài liệu |
| UC17 | Tải tài liệu |
| UC18 | Đánh giá hữu ích hoặc không, viết nhận xét |
| UC19 | Xóa đánh giá của mình |
| UC20 | Tạo, sửa, xóa bộ sưu tập; đặt `public`/`private` |
| UC21 | Thêm và bớt tài liệu trong bộ sưu tập |
| UC22 | Chia sẻ bộ sưu tập, tạo link mới |
| UC23 | Nhận gợi ý tài liệu trên trang chủ |
| UC24 | Xem thông báo |
| UC25 | Tạo yêu cầu tài liệu |
| UC26 | Hủy yêu cầu tài liệu |
| UC27 | Gửi file đáp ứng yêu cầu |
| UC28 | Xóa file đã gửi (đang `pending`) |
| UC29 | Chấp nhận hoặc từ chối file được gửi |
| UC30 | Tải file được gửi cho yêu cầu của mình |

**Manager**

| ID | Tên |
|---|---|
| UC31 | Duyệt tài liệu `pending` của trường |
| UC32 | Từ chối tài liệu |
| UC33 | CRUD học phần của trường |
| UC34 | Bật/tắt trạng thái học phần |
| UC35 | Xem lịch sử duyệt |
| UC36 | Xem thống kê của trường |

**Admin**

| ID | Tên |
|---|---|
| UC40 | CRUD trường; bật/tắt trạng thái trường |
| UC41 | CRUD môn học chung |
| UC42 | CRUD học phần (toàn hệ thống) |
| UC43 | Tạo tài khoản Manager |
| UC44 | Khóa, mở khóa tài khoản |
| UC45 | Duyệt tài liệu (gộp hoặc tạo trường, học phần mới) |
| UC46 | Từ chối tài liệu |
| UC47 | Gỡ tài liệu vi phạm và thu hồi điểm |
| UC48 | Xóa hẳn tài liệu |
| UC49 | Sửa tiêu đề, mô tả tài liệu |
| UC50 | Xóa nhận xét vi phạm |
| UC51 | Xem danh sách mọi tài liệu |
| UC52 | Xem thống kê toàn hệ thống |
| UC53 | Đổi mật khẩu (Admin và Manager) |

**Hệ thống (tác vụ nền)**

| ID | Tên |
|---|---|
| UC60 | Sinh ảnh xem trước |
| UC61 | Đóng yêu cầu hết hạn |
| UC62 | Gửi thông báo tổng hợp mở khóa |
| UC63 | Xóa tài khoản chưa xác minh sau 30 ngày |
| UC64 | Xóa thông báo đã đọc quá 90 ngày |
| UC65 | Xóa file offer bị từ chối sau 30 ngày |


### 8.2. Đặc tả các use case chính

**UC05 và UC06: Đăng ký và xác minh email**
- *Tiền điều kiện:* email chưa có tài khoản.
- *Luồng chính:* (1) nhập tên, email, mật khẩu; (2) hệ thống tạo tài khoản `role=user`, chưa xác minh; (3) gửi email chứa link ký có hạn 60 phút (qua queue); (4) người dùng bấm link; (5) hệ thống đặt `email_verified_at`, cộng +20 (key `signup:{id}`), gửi thông báo; (6) chuyển tới trang đăng nhập.
- *Luồng phụ:* email đã tồn tại thì báo lỗi (nếu là tài khoản Google thì báo dùng nút Google); link hết hạn thì chuyển về trang gửi lại; bấm link lần hai thì không cộng thêm.
- *Hậu điều kiện:* tài khoản có thể đăng nhập, `balance = 20`.

**UC08: Đăng nhập, đăng ký bằng Google**
- *Luồng chính:* chuyển sang Google → callback lấy `id`, `email`, `name` → kiểm tra Google đã xác minh email → nếu chưa có tài khoản thì tạo (đã xác minh), +20 ngay → đăng nhập.
- *Luồng phụ:* email trùng tài khoản đăng ký thường thì báo lỗi, không liên kết, không tạo tài khoản thứ hai; tài khoản bị khóa thì từ chối.

**UC11: Đăng tài liệu**
- *Tiền điều kiện:* User đã đăng nhập, đã xác minh, chưa đạt giới hạn 5 tài liệu trong ngày.
- *Luồng chính:* (1) chọn chế độ và nhập thông tin, chọn file; (2) kiểm tra file (dung lượng, định dạng thật, hash); (3) kiểm tra giới hạn ngày và trùng hash; (4) upload lên bucket private; (5) tạo `documents`; (6) chế độ A: `approved`, +2 điểm, thông báo; chế độ B/C: `pending`; (7) đẩy job xem trước.
- *Luồng phụ:* file sai định dạng, quá 20 MB, trùng hash, vượt giới hạn ngày, trường hoặc học phần không còn hợp lệ thì từ chối với thông báo cụ thể; DB lỗi thì xóa file đã upload.
- *Hậu điều kiện:* tài liệu `approved` hiển thị công khai, hoặc `pending` bị ẩn.

**UC16: Mở khóa tài liệu**
- *Tiền điều kiện:* User, tài liệu `approved`, không phải tác giả, chưa mở khóa, đủ ít nhất 5 điểm.
- *Luồng chính:* hệ thống khóa tài liệu và hai user → tạo `unlocks` → −5 người mở → +2 tác giả → tăng `unlock_count`, tính lại điểm uy tín → hiển thị nút Tải xuống.
- *Luồng phụ:* thiếu điểm thì toàn bộ rollback, báo "không đủ điểm"; bấm hai lần thì báo đã mở khóa; Admin/Manager không mở khóa.
- *Hậu điều kiện:* người mở có quyền tải và đánh giá; tác giả nhận +2 (mỗi người một lần).

**UC18: Đánh giá**
- *Tiền điều kiện:* đã mở khóa tài liệu còn `approved`.
- *Luồng chính:* chọn hữu ích hoặc không, có thể viết nhận xét (≤ 500 ký tự) → lưu (hoặc cập nhật) → đếm lại bộ đếm → nếu đạt mốc 10 thì +2 cho tác giả và thông báo → tính lại điểm uy tín.
- *Luồng phụ:* chưa mở khóa thì từ chối; đổi ý qua lại không cộng lặp thưởng.

**UC31 và UC45: Duyệt tài liệu**
- *Tiền điều kiện:* tài liệu `pending`; Manager chỉ duyệt tài liệu thuộc trường mình (chế độ B); chế độ C chỉ Admin.
- *Luồng chính:* (1) xem ảnh xem trước, tải file gốc; (2) kiểm tra gợi ý "trùng với trường/học phần có sẵn"; (3) chỉnh tên nếu cần; (4) chọn môn chung nếu học phần mới; (5) bấm Duyệt; (6) hệ thống khóa tài liệu, xác định trường (gộp hoặc tạo, chỉ Admin), xác định học phần (gộp hoặc tạo), đặt `approved`, +2 điểm, gửi thông báo; (7) hiển thị kết quả gộp hoặc tạo mới.
- *Luồng phụ:* trường `inactive` thì chặn duyệt (vẫn từ chối được); thiếu môn chung khi tạo học phần mới thì báo lỗi; hai người duyệt cùng lúc thì người sau thấy tài liệu đã xử lý.
- *Hậu điều kiện:* tài liệu hiển thị công khai; `custom_*` được giữ để lưu vết.

**UC47: Gỡ tài liệu vi phạm**
- *Tiền điều kiện:* Admin, tài liệu `approved`.
- *Luồng chính:* nhập lý do (bắt buộc) → đặt `removed` → nếu tài liệu từng được +2 thì thu hồi `min(2, balance)` (key `revoke:{id}`) → ghi `audit_logs` → thông báo tác giả.
- *Hậu điều kiện:* tài liệu biến mất khỏi danh sách và gợi ý; người đã mở khóa mất quyền tải, không hoàn điểm; các khoản +2 từ lượt mở khóa giữ nguyên.

**UC25, UC27, UC29: Yêu cầu tài liệu**
- *Luồng chính:* (1) A tạo yêu cầu (điểm thưởng, thời hạn), không bị trừ điểm; (2) B gửi file (kiểm tra như đăng tài liệu, ≤ 5 file), A nhận thông báo; (3) A xem và tải từng file; (4) A chấp nhận: B nhận điểm thưởng do hệ thống cấp, B nhận thông báo; hoặc từ chối: B nhận thông báo.
- *Luồng phụ:* yêu cầu đã đóng hoặc quá hạn thì không gửi và không chấp nhận được; A tự gửi cho yêu cầu của mình bị chặn; A hủy hoặc hết hạn thì offer chưa chấp nhận tự `rejected` (không thông báo).
- *Hậu điều kiện:* file chấp nhận chỉ phục vụ A, không công khai và không được +2 điểm đăng tài liệu.

**UC70: Cập nhật file tài liệu**
- *Tiền điều kiện:* tác giả, tài liệu `approved`.
- *Luồng chính:* (1) chọn file mới; (2) kiểm tra file (dung lượng, định dạng thật, hash); (3) khóa tài liệu, kiểm tra hash khác file hiện tại và không trùng tài liệu khác; (4) upload file mới, cập nhật bản ghi, xóa ảnh xem trước cũ; (5) xóa file cũ; (6) sinh lại ảnh xem trước; (7) gửi thông báo cho người đã mở khóa.
- *Luồng phụ:* file không thay đổi, trùng tài liệu khác, sai định dạng thì từ chối; DB lỗi thì xóa file mới đã upload.
- *Hậu điều kiện:* người đã mở khóa tải bản mới không mất điểm; điểm uy tín và đánh giá giữ nguyên.

**UC22: Chia sẻ bộ sưu tập**
- *Luồng chính:* chủ đặt `public` → sao chép link `/c/{token}` → người khác (kể cả khách) xem danh sách tài liệu `approved`.
- *Luồng phụ:* chủ bấm "Tạo link mới" thì link cũ hết hiệu lực; chuyển về `private` thì người khác nhận 404.

**UC23: Gợi ý trang chủ** — xem mục 7.7.

---

## 9. Bảng quy tắc nghiệp vụ

| Nhóm | Quy tắc |
|---|---|
| Tài khoản | Một email một tài khoản; chưa xác minh không đăng nhập được; link xác minh 60 phút; tài khoản không xác minh bị xóa sau 30 ngày; Admin khóa được mọi tài khoản trừ chính mình |
| Điểm | Chỉ `CreditService` đổi số dư; không âm; mọi giao dịch có `idempotency_key` duy nhất; thu hồi trừ tối đa tới 0 |
| Cập nhật file | Không duyệt lại, không giới hạn số lần, không tính vào 5 tài liệu mỗi ngày, không cộng điểm; người đã mở khóa tải bản mới miễn phí |
| Đăng tài liệu | ≤ 20 MB; PDF/DOCX/PPTX; kiểm tra định dạng thật; tối đa 5 tài liệu mỗi ngày dương lịch (tính mọi trạng thái); chặn trùng hash với tài liệu `pending` hoặc `approved` |
| Danh mục | Trường, học phần `inactive` bị ẩn khỏi danh sách chọn khi **đăng**, nhưng dữ liệu cũ vẫn xem và tải bình thường; học phần của trường `inactive` cũng không chọn được khi đăng; có tài liệu thì không xóa, chỉ `inactive` |
| Duyệt | Trường `inactive` thì chặn duyệt (vẫn từ chối được); tên trùng thì gộp tự động; chế độ C chỉ Admin |
| Mở khóa | −5 người mở, +2 tác giả, mỗi người một lần; Admin và Manager không mở khóa; tác giả không cần mở khóa |
| Lượt xem | Mỗi user một lần; chỉ role `user`; không tính tác giả |
| Đánh giá | Chỉ người đã mở khóa; nhận xét ≤ 500 ký tự, công khai; +2 mỗi 10 lượt hữu ích |
| Gỡ, xóa | Gỡ chỉ tài liệu `approved`; xóa hẳn chỉ khi chưa có `unlocks`; thu hồi `min(2, balance)`; không hoàn 5 điểm |
| Bộ sưu tập | ≤ 20 bộ sưu tập, ≤ 200 tài liệu mỗi bộ; chỉ thêm tài liệu `approved`; trang công khai không cho tải |
| Yêu cầu | Điểm thưởng 1 đến 10; thời hạn 1 giờ đến 30 ngày; ≤ 5 file mỗi người cho mỗi yêu cầu; nhiều file được chấp nhận; hết hạn luôn thành `expired` |
| Thông báo | Mở khóa gộp theo ngày; còn lại gửi ngay; dọn thông báo đã đọc sau 90 ngày |

---

## 10. Đồng thời, an toàn dữ liệu và bảo mật

**Đồng thời và toàn vẹn**
- `lockForUpdate` trên dòng tài liệu, user, yêu cầu, offer; thứ tự khóa nhất quán (tài liệu trước, user sau; hai user theo id tăng dần) để tránh deadlock.
- `Cache::lock` theo user (giới hạn đăng bài), theo hash (chống trùng file), theo yêu cầu và hash (chống gửi trùng).
- Unique index là chốt chặn cuối cho mọi giới hạn "mỗi người một lần".
- Upload file **trước**, ghi DB **sau**, xóa file nếu DB lỗi; xóa file **sau** khi commit khi xóa dữ liệu, để không bao giờ có bản ghi trỏ vào file đã mất.
- Bộ đếm được đếm lại từ dữ liệu gốc (đánh giá) hoặc cập nhật bằng `increment` trực tiếp (không đổi `updated_at`).

**Bảo mật**
- `service_role` key của Supabase chỉ ở server; file gốc chỉ tải qua signed URL ngắn hạn sau khi Policy cho phép; không hiển thị `file_path`.
- Phân quyền hai lớp: middleware `role` cộng Policy; Manager luôn lọc theo `university_id` từ tài khoản; truy cập sai phạm vi trả **404** để không lộ sự tồn tại.
- Chống XSS: nội dung người dùng luôn xuất bằng `{{ }}` của Blade; biểu đồ vẽ bằng canvas.
- Chống lạm dụng: `throttle` cho đăng nhập, đăng ký, gửi lại email, mở khóa, tải, gửi file, đánh giá; chống zip bomb; kiểm tra định dạng thật của file.
- Chuyển hướng thông báo chỉ tới đường dẫn nội bộ; `/_cron/{token}` dùng `hash_equals` và trả 404 khi sai token.
- Phía sau proxy Render: `trustProxies('*')` và ép HTTPS ở production để link có chữ ký không sai scheme.

---

## 11. Tác vụ định kỳ

GitHub Actions gọi `/_cron/{CRON_TOKEN}` mỗi 5 phút, route này chạy `schedule:run`. Vì ping có thể trễ, mọi tác vụ đều **idempotent**.

| Tác vụ | Chu kỳ | Việc làm |
|---|---|---|
| `requests:expire` | 5 phút | Yêu cầu quá hạn chuyển `expired`, offer chưa chấp nhận chuyển `rejected` |
| `SendUnlockDigestJob` | 5 phút | Gửi thông báo tổng hợp lượt mở khóa của ngày hôm qua (mỗi tác giả tối đa một thông báo mỗi ngày) |
| `users:purge-unverified` | Hằng ngày | Xóa tài khoản đăng ký thường chưa xác minh quá 30 ngày |
| `notifications:purge` | Hằng ngày | Xóa thông báo đã đọc quá 90 ngày |
| `offers:purge-rejected-files` | Hằng ngày | Xóa file của offer bị từ chối quá 30 ngày (đặt `file_path = ''`) |

---

## 12. Cấu trúc mã nguồn

| Thư mục | Nội dung chính |
|---|---|
| `app/Services` | `DocumentUpdateService`, `CreditService`, `NotificationService`, `SignupBonusService`, `AuditService`, `StorageService`, `FileInspector`, `DocumentUploadService`, `DocumentManageService`, `DocumentReviewService`, `PreviewService`, `DocumentViewService`, `QualityScoreService`, `RecommendationService`, `UnlockService`, `RatingService`, `DocumentRequestService`, `RequestOfferService`, `StatisticsService` |
| `app/Http/Controllers` | `Auth/*`, `DocumentController`, `DocumentBrowseController`, `HomeController`, `UnlockController`, `RatingController`, `CollectionController`, `PublicCollectionController`, `NotificationController`, `DocumentRequestController`, `RequestOfferController`, `ProfileController`, `Admin/*`, `Manager/*`, `Account/PasswordController` |
| `app/Models` | `User`, `University`, `Subject`, `Course`, `Document`, `PendingDocument` (VIEW), `Unlock`, `DocumentPreview`, `DocumentRating`, `Collection`, `UserNotification`, `AuditLog`, `CreditTransaction`, `DocumentRequest`, `RequestOffer` |
| `app/Policies` | `DocumentPolicy` (xem, tải, sửa, xóa, duyệt, quản lý, tạo lại xem trước), `CollectionPolicy` |
| `app/Http/Middleware` | `EnsureRole`, `EnsureActive`, `RedirectStaffFromStudentArea` |
| `app/Jobs` | `GeneratePreviewJob`, `SendUnlockDigestJob`, `NotifyDocumentUpdatedJob` |
| `app/Console/Commands` | `ExpireRequests`, `PurgeUnverifiedUsers`, `PurgeReadNotifications`, `PurgeRejectedOfferFiles` |
| `app/Mail` | `GmailApiTransport` |
| `routes` | `auth`, `documents`, `browse`, `collections`, `requests`, `account`, `admin`, `manager`, `console` |
| `config` | `points` (số điểm), `docshare` (giới hạn), `quality` (trọng số điểm uy tín), `supabase`, `services` |
| `resources/views` | `layouts`, `partials`, `auth`, `profile`, `documents`, `collections`, `notifications`, `requests`, `staff`, `admin`, `manager`, `account` |
| Gốc dự án | `Dockerfile`, `.dockerignore`, `docker/` (php.ini, php-fpm, nginx, supervisord, start.sh), `.github/workflows/scheduler.yml`, `DEPLOY.md` |

Các con số (5 điểm mở khóa, 20 MB, 5 tài liệu mỗi ngày, trọng số 0,6/0,4, ...) nằm trong `config/`, đổi không phải sửa code.

---

## 13. Triển khai và vận hành

Chi tiết từng bước nằm trong `DEPLOY.md`. Tóm tắt:

1. Tạo dự án Laravel 11, `composer require laravel/socialite`, xóa migration `users` mặc định, ghép các gói theo thứ tự `part2 → part12` (file trùng tên lấy bản sau).
2. Dựng dịch vụ: Aiven MySQL, Supabase (bucket `documents` private và `previews` public), Google Cloud (OAuth và Gmail API), Render (Docker), GitHub (secret `CRON_URL`).
3. **Chạy `migrate` và `db:seed --class=AdminSeeder` từ máy local** trỏ tới Aiven (Render free không có shell; không tự chạy khi khởi động).
4. Điền biến môi trường trên Render (`APP_*`, `DB_*`, `SUPABASE_*`, `GOOGLE_*`, `GMAIL_*`, `CRON_TOKEN`, `SESSION/CACHE/QUEUE = database`, `APP_TIMEZONE = Asia/Ho_Chi_Minh`).
5. Container chạy nginx, php-fpm (2 tiến trình) và 1 queue worker bằng Supervisor; kiểm tra sức khỏe tại `/up`.
6. Làm 10 bước kiểm thử thủ công trong `DEPLOY.md`.

Cấu hình bắt buộc cần nhớ: múi giờ MySQL `+07:00` (để `created_at` do DB ghi khớp với `now()` của Laravel), CA certificate của Aiven, `trustProxies`.

---

## 14. Cập nhật file, giới hạn và rủi ro

### 14.1. Cập nhật file tài liệu (UC70): đã triển khai ở gói 12

Chức năng này ban đầu bị bỏ sót trong các gói 2 đến 11 (chỉ mới có thiết kế); gói `docshare_part12.zip` đã bổ sung đầy đủ: `DocumentUpdateService`, `NotifyDocumentUpdatedJob`, `DocumentPolicy::updateFile`, form `documents/file`, hai route `documents.file.edit` và `documents.file.update`, nút "Cập nhật file" trong trang "Tài liệu đã tải lên".

Một tình huống biên: nếu tác giả thay file ngay trong lúc job xem trước của bản cũ đang chạy, job cũ có thể ghi ảnh của bản cũ trước khi job mới chạy xong; job mới (chạy sau, cùng một worker) luôn thay toàn bộ ảnh, nên kết quả cuối cùng đúng.

### 14.2. Các giới hạn khác

| Hạng mục | Mô tả |
|---|---|
| Kiểm thử | Chưa chạy trong Laravel thật; chưa có test tự động. Các điểm dễ lỗi nhất: Supabase (signed URL), Gmail API, LibreOffice trong Docker (font tiếng Việt, RAM), cú pháp Blade, truy vấn MySQL |
| Render free | Web ngủ sau khoảng 15 phút; RAM 512 MB nên LibreOffice có thể bị OOM (khi đó dùng nút tạo lại); ổ đĩa tạm thời |
| Gmail | Khoảng 500 email mỗi ngày; chỉ gửi từ đúng tài khoản Gmail; refresh token hết hạn sau 7 ngày nếu consent screen ở "Testing" |
| GitHub Actions | Không đảm bảo đúng giờ; bị tắt lịch nếu repo public không hoạt động 60 ngày |
| Tìm kiếm | Dùng `LIKE`, chậm dần khi dữ liệu lớn (chưa có FULLTEXT) |
| Chống trùng file | Chỉ bắt file giống từng byte |
| Giới hạn đăng bài | Tác giả xóa tài liệu `pending`/`rejected` thì được trả lại lượt trong ngày (chấp nhận vì loại này không được điểm) |
| Người gửi file yêu cầu | Không có trang "file tôi đã gửi"; yêu cầu đóng thì người gửi chỉ nhận thông báo kết quả |
| Admin tạo lại xem trước | Policy cho phép Admin nhưng chưa có nút trong giao diện quản lý |
| Thông báo | Không thời gian thực; số chưa đọc chỉ cập nhật khi tải trang |
| Tài khoản | Không có chức năng xóa tài khoản (chỉ khóa); không liên kết tài khoản Google với tài khoản thường |

---

## 15. Các quyết định thiết kế đã chốt

| Chủ đề | Quyết định |
|---|---|
| Thu hồi điểm khi gỡ | Chỉ thu hồi +2 đăng bài, trừ `min(2, balance)`; không hoàn 5 điểm cho người đã mở khóa |
| Tổng điểm lưu thông | `SUM(users.balance)` |
| Điểm uy tín | Hai yếu tố (60% hữu ích, 40% mở khóa trên lượt xem); tài liệu mới không được tính trung lập |
| Học phần/trường `inactive` | Ẩn khỏi danh sách chọn khi đăng; dữ liệu cũ vẫn xem và tải |
| Trùng file | Chặn hẳn với `pending`/`approved`; `rejected`/`removed` đăng lại được |
| Cập nhật file | Chỉ tác giả, chỉ tài liệu `approved`; đổi được loại file; không duyệt lại; không giới hạn số lần; xóa ảnh xem trước cũ ngay; thông báo cho người đã mở khóa; người đã mở khóa không mất điểm |
| Email | Xác minh bắt buộc; Google thì +20 ngay; không liên kết hai loại tài khoản |
| Giới hạn đăng bài | 5 mỗi ngày dương lịch, tính mọi trạng thái |
| Bộ sưu tập | Chỉ `public`/`private`; giữ token khi đổi chế độ; có nút tạo link mới |
| Yêu cầu tài liệu | Không giới hạn số file được chấp nhận; yêu cầu vẫn mở sau khi chấp nhận; hết hạn luôn `expired`; mỗi người ≤ 5 file cho mỗi yêu cầu |
| Admin/Manager | Giao diện quản lý riêng; không đăng, không mở khóa, không có điểm |
| Manager | Không đổi trường; nhiều Manager mỗi trường; tự bật/tắt học phần của trường mình |
| Hạ tầng | Render free (một container), Aiven, Supabase, Gmail API, GitHub Actions; `migrate` chạy thủ công |

---

## 16. Thuật ngữ

| Thuật ngữ | Giải thích |
|---|---|
| **Học phần** | Môn học cụ thể của một trường (ví dụ "Giải tích 1" của trường X) |
| **Môn học chung** | Nhóm gom nhiều học phần cùng nội dung giữa các trường; dùng cho gợi ý và thống kê |
| **Mở khóa** | Dùng điểm để được tải tài liệu; mỗi người một lần cho mỗi tài liệu |
| **Điểm uy tín** | `quality_score` thang 100 của tài liệu |
| **Idempotency key** | Khóa duy nhất của một giao dịch điểm, đảm bảo không cộng hoặc trừ trùng |
| **Signed URL** | Link tải tạm thời có chữ ký, hết hạn sau 60 giây |
| **Signed route** | Link có chữ ký của Laravel (dùng cho xác minh email) |
| **Offer** | File người khác gửi để đáp ứng một yêu cầu tài liệu |
| **Chế độ A/B/C** | Ba cách nhập trường và học phần khi đăng tài liệu (có sẵn, học phần mới, trường mới) |
| **Scheduler** | Bộ lập lịch của Laravel (`schedule:run`), ở đây được kích hoạt từ ngoài qua `/_cron` |
