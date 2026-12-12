<?php

namespace App\Console\Commands;

use App\Models\RequestOffer;
use App\Services\StorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/** S6: xóa FILE của offer bị từ chối sau 30 ngày (giữ lại bản ghi, file_path = ''). Offer accepted không bao giờ bị xóa file. */
class PurgeRejectedOfferFiles extends Command
{
    protected $signature = 'offers:purge-rejected-files';
    protected $description = 'Xóa file của offer bị từ chối quá 30 ngày';

    public function handle(StorageService $storage): int
    {
        $n = 0;
        RequestOffer::where('status', 'rejected')->where('file_path', '!=', '')
            ->where('decided_at', '<', now()->subDays(config('docshare.rejected_file_days')))
            ->chunkById(100, function ($chunk) use ($storage, &$n) {
                foreach ($chunk as $o) {
                    try {
                        $storage->delete(config('supabase.bucket_private'), $o->file_path);
                        $o->update(['file_path' => '']);                 // chỉ đổi sau khi xóa file thành công
                        $n++;
                    } catch (\Throwable $e) {
                        Log::warning('Purge offer file failed', ['offer' => $o->id, 'err' => $e->getMessage()]);   // lần chạy sau thử lại
                    }
                }
            });
        $this->info("Đã xóa file của {$n} offer.");
        return self::SUCCESS;
    }
}
