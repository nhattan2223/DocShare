<?php

namespace App\Services;

use App\Exceptions\RatingException;
use App\Models\{Document, DocumentRating, Unlock, User};
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class RatingService
{
    public function __construct(
        private CreditService $credit,
        private QualityScoreService $quality,
        private NotificationService $notify,
        private AuditService $audit,
    ) {}

    public function rate(User $user, int $docId, bool $helpful, ?string $text): void
    {
        $bonus = 0; $title = ''; $count = 0;

        DB::transaction(function () use ($user, $docId, $helpful, $text, &$bonus, &$title, &$count) {
            $doc = Document::whereKey($docId)->lockForUpdate()->firstOrFail();

            if ($user->role !== 'user') throw new RatingException('Chỉ người dùng mới được đánh giá.');
            if ($doc->status !== 'approved') throw new RatingException('Tài liệu không khả dụng.');
            if (!Unlock::where('user_id', $user->id)->where('document_id', $doc->id)->exists())
                throw new RatingException('Chỉ người đã mở khóa mới được đánh giá.');   // tác giả không có unlock nên không đánh giá được

            DocumentRating::updateOrCreate(
                ['document_id' => $doc->id, 'user_id' => $user->id],
                ['is_helpful' => $helpful, 'review_text' => $text]
            );

            $this->recount($doc);
            $bonus = $this->grantBonuses($doc);
            $this->quality->recalculate($doc);
            $title = $doc->title; $count = $doc->helpful_count;
        });

        if ($bonus > 0) {                                  // chỉ báo khi thật sự mới được cộng (N4)
            $docUser = Document::find($docId);
            $this->notify->send($docUser->user_id, 'helpful_bonus', 'Bạn nhận điểm thưởng',
                "Tài liệu \"{$title}\" đạt {$count} lượt hữu ích, bạn nhận +" . ($bonus * config('points.helpful_bonus')) . ' điểm.',
                ['document_id' => $docId, 'url' => "/documents/{$docId}"]);
        }
    }

    /** Người đánh giá tự xóa, hoặc Admin xóa nhận xét vi phạm. Không thu hồi điểm thưởng (N5). */
    public function delete(User $actor, int $ratingId): void
    {
        DB::transaction(function () use ($actor, $ratingId) {
            $rating = DocumentRating::whereKey($ratingId)->lockForUpdate()->firstOrFail();
            $isOwner = $rating->user_id === $actor->id;
            if (!$isOwner && $actor->role !== 'admin') throw new AuthorizationException();

            $doc = Document::whereKey($rating->document_id)->lockForUpdate()->firstOrFail();
            $rating->delete();

            $this->recount($doc);
            $this->quality->recalculate($doc);

            if (!$isOwner) {                               // Admin xóa thì ghi audit_logs, người dùng tự xóa thì không
                $this->audit->log('rating.delete', 'document_rating', $ratingId,
                    ['document_id' => $doc->id, 'user_id' => $rating->user_id]);
            }
        });
    }

    /** Đếm lại từ dữ liệu gốc (không cộng dồn nên không bao giờ lệch); không đổi updated_at */
    private function recount(Document $doc): void
    {
        $doc->helpful_count   = DocumentRating::where('document_id', $doc->id)->where('is_helpful', true)->count();
        $doc->unhelpful_count = DocumentRating::where('document_id', $doc->id)->where('is_helpful', false)->count();
        DB::table('documents')->where('id', $doc->id)->update([
            'helpful_count' => $doc->helpful_count, 'unhelpful_count' => $doc->unhelpful_count,
        ]);
    }

    /** Mỗi 10 lượt hữu ích +2; key helpful_bonus:{doc}:{mốc} chống cộng lặp khi đổi ý qua lại */
    private function grantBonuses(Document $doc): int
    {
        $new = 0;
        for ($n = 1, $max = intdiv($doc->helpful_count, 10); $n <= $max; $n++) {
            $tx = $this->credit->apply($doc->user_id, (int) config('points.helpful_bonus'), 'helpful_bonus',
                "helpful_bonus:{$doc->id}:{$n}", 'document', $doc->id, 'Đạt ' . ($n * 10) . ' lượt hữu ích');
            if ($tx) $new++;
        }
        return $new;
    }
}
