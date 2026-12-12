# Gắn gói Yêu cầu tài liệu + điều chỉnh AG1

1. Chép đè app/, config/, routes/, resources/ vào dự án (layouts/app.blade.php, ProfileController, profile/show.blade.php, config/docshare.php được cập nhật).
2. routes/web.php: thêm  require __DIR__.'/requests.php';
   Route /profile/credits vẫn gọi ProfileController@credits (chuyển về /profile#history). View profile/credits.blade.php không còn dùng, có thể xóa.
3. routes/console.php, thêm:
     Schedule::command('requests:expire')->everyFiveMinutes();
     Schedule::command('offers:purge-rejected-files')->daily();
4. Bảng document_requests, request_offers (có file_hash) và credit_transactions.type = request_reward đã có trong migration 16 bảng.
5. Thông báo dùng các type: request_offer_received, offer_accepted, offer_rejected (đã có icon trong trang thông báo).
