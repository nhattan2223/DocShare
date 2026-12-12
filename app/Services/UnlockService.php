<?php

namespace App\Services;

use App\Exceptions\UnlockException;
use App\Models\{Document, Unlock, User};
use Illuminate\Support\Facades\DB;

class UnlockService
{
    public function __construct(
        private CreditService $credit,
        private QualityScoreService $quality,
        private RecommendationService $recs,
    ) {}

    /** Toàn bộ trong MỘT transaction: lỗi ở bất kỳ bước nào thì rollback hết */
    public function unlock(User $user, int $documentId): Unlock
    {
        if ($user->role !== 'user') throw new UnlockException('Chỉ người dùng mới mở khóa được tài liệu.');   // M1

        $unlock = DB::transaction(function () use ($user, $documentId) {
            // Khóa dòng tài liệu (cùng khóa với đánh giá, xóa, cập nhật)
            $doc = Document::whereKey($documentId)->lockForUpdate()->firstOrFail();

            if ($doc->status !== 'approved') throw new UnlockException('Tài liệu không khả dụng.');
            if ($doc->user_id === $user->id) throw new UnlockException('Bạn là tác giả, có thể tải trực tiếp.');
            if (Unlock::where('user_id', $user->id)->where('document_id', $doc->id)->exists())
                throw new UnlockException('Bạn đã mở khóa tài liệu này.');

            // Khóa 2 user theo thứ tự id tăng dần để không deadlock khi hai người mở bài của nhau cùng lúc
            User::whereIn('id', [$user->id, $doc->user_id])->orderBy('id')->lockForUpdate()->get();

            $cost = (int) config('points.unlock_cost');
            $unlock = Unlock::create(['user_id' => $user->id, 'document_id' => $doc->id, 'points_spent' => $cost]);

            // -5 người mở (thiếu điểm thì ném InsufficientCreditException và rollback)
            $this->credit->apply($user->id, -$cost, 'unlock_spend', "unlock_spend:{$unlock->id}",
                'unlock', $unlock->id, "Mở khóa: {$doc->title}");

            // +2 tác giả; unique (user_id, document_id) bảo đảm "mỗi người tính một lần"
            $this->credit->apply($doc->user_id, (int) config('points.unlock_earn'), 'unlock_earn', "unlock_earn:{$unlock->id}",
                'unlock', $unlock->id, "Có người mở khóa: {$doc->title}");

            // toBase: không làm đổi updated_at của tài liệu
            DB::table('documents')->where('id', $doc->id)->increment('unlock_count');
            $this->quality->recalculate($doc->fresh());

            return $unlock;
        });

        $this->recs->forget($user->id);      // gợi ý trang chủ cập nhật ngay
        return $unlock;
    }
}
