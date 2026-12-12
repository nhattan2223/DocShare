<?php

namespace App\Jobs;

use App\Models\Document;
use App\Services\PreviewService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GeneratePreviewJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 240;
    public array $backoff = [30, 120];

    public function __construct(public int $documentId)
    {
        $this->onQueue('previews');
    }

    public function handle(PreviewService $svc): void
    {
        $doc = Document::find($this->documentId);
        if (!$doc) return;                  // đã bị xóa
        $svc->generate($doc);
    }

    /** Sau lần thử cuối: preview_status = failed (trong lúc thử lại vẫn là pending) */
    public function failed(\Throwable $e): void
    {
        Document::whereKey($this->documentId)->update(['preview_status' => 'failed']);
        Log::error('Preview failed', ['doc' => $this->documentId, 'err' => $e->getMessage()]);
    }
}
