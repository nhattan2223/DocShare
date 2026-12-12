<?php

namespace App\Services;

use App\Models\Document;

class QualityScoreService
{
    /** quality_score = 100 × (0.6 × tỷ lệ hữu ích + 0.4 × tỷ lệ mở khóa trên lượt xem) */
    public function recalculate(Document $doc): void
    {
        $rated = $doc->helpful_count + $doc->unhelpful_count;
        $h = $rated > 0 ? $doc->helpful_count / $rated : 0;
        $u = $doc->view_count > 0 ? min($doc->unlock_count / $doc->view_count, 1) : 0;

        $score = round(100 * (config('quality.w_helpful') * $h + config('quality.w_unlock') * $u), 2);

        Document::whereKey($doc->id)->toBase()->update(['quality_score' => $score]);   // không đổi updated_at
    }
}
