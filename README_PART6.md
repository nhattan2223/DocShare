# Gắn gói Phần 6 + 7

1. Chép đè app/, routes/, resources/ vào dự án (DocumentPolicy, DocumentViewService, DocumentBrowseController, show.blade.php, home.blade.php, routes/documents.php được cập nhật).
2. routes/console.php, thêm:
     use Illuminate\Support\Facades\Schedule;
     Schedule::job(new \App\Jobs\SendUnlockDigestJob)->everyFiveMinutes();   // job idempotent, an toàn khi chạy lại
3. Bảng unlocks, document_ratings đã có trong migration 16 bảng; credit_transactions.type đã có unlock_spend, unlock_earn, helpful_bonus.
4. Admin xóa nhận xét: gọi RatingService::delete($admin, $ratingId) (route Admin sẽ viết ở phần quản lý tài liệu).
