<?php

namespace App\Jobs;

use App\Models\{CreditTransaction, UserNotification};
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;

/** Chạy mỗi 5 phút qua Scheduler nhưng idempotent: mỗi tác giả tối đa 1 thông báo cho mỗi ngày */
class SendUnlockDigestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function handle(NotificationService $notify): void
    {
        $day = now()->subDay()->toDateString();                          // hôm qua theo giờ Việt Nam
        if (Cache::has("unlock-digest:{$day}:done")) return;
        if (!Cache::add("unlock-digest:{$day}:running", 1, 300)) return;

        CreditTransaction::where('type', 'unlock_earn')
            ->whereBetween('created_at', ["{$day} 00:00:00", "{$day} 23:59:59"])
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(*) AS n, SUM(amount) AS pts')
            ->get()
            ->each(function ($row) use ($notify, $day) {
                $sent = UserNotification::where('user_id', $row->user_id)
                    ->where('type', 'unlock_digest')->where('data->date', $day)->exists();
                if ($sent) return;                                       // ngày không có lượt nào thì không có dòng
                $notify->send($row->user_id, 'unlock_digest', 'Tài liệu của bạn được mở khóa',
                    "Hôm qua có {$row->n} lượt mở khóa tài liệu của bạn, bạn nhận +{$row->pts} điểm.",
                    ['date' => $day, 'url' => '/profile/credits']);
            });

        Cache::put("unlock-digest:{$day}:done", 1, now()->addDays(2));
    }
}
