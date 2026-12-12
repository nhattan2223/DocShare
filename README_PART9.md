# Gắn gói Bộ sưu tập + Thông báo

1. Chép đè app/, config/, routes/, resources/ vào dự án (DocumentBrowseController, documents/show.blade.php, profile/show.blade.php, config/docshare.php, create-manager.blade.php được cập nhật).
2. routes/web.php: thêm  require __DIR__.'/collections.php';
3. routes/console.php: thêm
     Schedule::command('notifications:purge')->daily();
4. Model Collection nằm trong App\Models; trong file nào dùng cả Illuminate\Support\Collection thì đặt alias để tránh nhầm.
5. Carbon dùng tiếng Việt cho diffForHumans: trong AppServiceProvider::boot() thêm  \Carbon\Carbon::setLocale('vi');  và đặt APP_LOCALE=vi nếu muốn.
6. Chuông thông báo ở layout đã có sẵn; số chưa đọc cập nhật khi tải trang (R4).
