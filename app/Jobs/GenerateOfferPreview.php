<?php

namespace App\Jobs;

use App\Models\RequestOffer;
use App\Services\PreviewService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;

class GenerateOfferPreview implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 3;
    public int $timeout = 240;
    public array $backoff = [30, 120];

    public function __construct(public int $offerId)
    {
        $this->onQueue('previews');
    }

    public function handle(PreviewService $renderer): void
    {
        $offer = RequestOffer::with('request')->find($this->offerId);
        if (!$offer || !$offer->canPreview()) return;

        $renderer->render($offer->file_path, $offer->extension, function ($pages, $files) use ($offer) {
            $images = [];
            foreach ($files as $file) {
                $images[] = base64_encode(file_get_contents($file));
            }
            // Chỉ cập nhật hàng đang chờ. Quyết định duyệt hoặc đóng yêu cầu xóa hàng này.
            if ($offer->request->isOpenNow()) {
                $this->pending()->update(['status' => 'ready', 'images' => json_encode($images, JSON_THROW_ON_ERROR)]);
            }
        });
    }

    public function failed(\Throwable $error): void
    {
        $this->pending()->update(['status' => 'failed']);
    }

    private function pending()
    {
        return DB::table('request_offer_previews')->where('offer_id', $this->offerId)->where('status', 'pending');
    }
}
