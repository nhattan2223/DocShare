<?php

namespace App\Services;

use App\Models\{Document, User};
use Illuminate\Support\Facades\DB;

class DocumentViewService
{
    public function __construct(private QualityScoreService $quality) {}

    /** Mỗi user một lần; khách, tác giả, Admin/Manager không tính. @return bool true nếu vừa ghi lượt xem mới */
    public function record(Document $doc, ?User $user): bool
    {
        if (!$user || $user->role !== 'user' || $doc->status !== 'approved' || $doc->user_id === $user->id) return false;

        return DB::transaction(function () use ($doc, $user) {
            // unique (document_id, user_id): hai request song song không đếm trùng
            $inserted = DB::table('document_views')->insertOrIgnore([
                'document_id' => $doc->id, 'user_id' => $user->id, 'created_at' => now(),
            ]);
            if ($inserted !== 1) return false;

            DB::table('documents')->where('id', $doc->id)->increment('view_count');   // không đổi updated_at
            $this->quality->recalculate($doc->fresh());
            return true;
        });
    }
}
