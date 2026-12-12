<?php

namespace App\Console\Commands;

use App\Models\UserNotification;
use Illuminate\Console\Command;

/** S2: xóa thông báo ĐÃ ĐỌC quá 90 ngày; thông báo chưa đọc giữ nguyên */
class PurgeReadNotifications extends Command
{
    protected $signature = 'notifications:purge';
    protected $description = 'Xóa thông báo đã đọc quá 90 ngày';

    public function handle(): int
    {
        $n = UserNotification::whereNotNull('read_at')->where('read_at', '<', now()->subDays(90))->delete();
        $this->info("Đã xóa {$n} thông báo.");
        return self::SUCCESS;
    }
}
