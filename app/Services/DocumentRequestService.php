<?php

namespace App\Services;

use App\Exceptions\RequestException;
use App\Models\{DocumentRequest, RequestOffer, User};
use Illuminate\Support\Facades\DB;

class DocumentRequestService
{
    /** Người đăng KHÔNG bị trừ điểm, không gọi CreditService */
    public function create(User $user, array $data): DocumentRequest
    {
        if ($user->role !== 'user') throw new RequestException('Chỉ người dùng mới tạo được yêu cầu.');
        return DocumentRequest::create([
            'user_id' => $user->id, 'title' => $data['title'], 'description' => $data['description'] ?? null,
            'reward_points' => (int) $data['reward_points'], 'expires_at' => $data['expires_at'], 'status' => 'open',
        ]);
    }

    /** Hủy: các offer chưa accepted chuyển rejected (không gửi thông báo, S5/T3) */
    public function cancel(User $owner, int $requestId): void
    {
        DB::transaction(function () use ($owner, $requestId) {
            $req = DocumentRequest::whereKey($requestId)->lockForUpdate()->firstOrFail();
            if ($req->user_id !== $owner->id) throw new RequestException('Bạn không có quyền hủy yêu cầu này.');
            if ($req->status !== 'open') throw new RequestException('Yêu cầu đã đóng.');
            $req->update(['status' => 'cancelled', 'closed_at' => now()]);
            $this->rejectPending($req->id, 'Yêu cầu đã bị hủy');
        });
    }

    /** Hết hạn: luôn chuyển expired kể cả khi đã có file được chấp nhận (C7). Idempotent. */
    public function expireDue(): int
    {
        $n = 0;
        DocumentRequest::where('status', 'open')->where('expires_at', '<=', now())->select('id')
            ->chunkById(100, function ($chunk) use (&$n) {
                foreach ($chunk as $row) {
                    DB::transaction(function () use ($row, &$n) {
                        $req = DocumentRequest::whereKey($row->id)->lockForUpdate()->first();
                        if (!$req || $req->status !== 'open') return;        // đã bị hủy trong lúc chờ
                        $req->update(['status' => 'expired', 'closed_at' => now()]);
                        $this->rejectPending($req->id, 'Yêu cầu đã hết hạn');
                        $n++;
                    });
                }
            });
        return $n;
    }

    private function rejectPending(int $requestId, string $reason): void
    {
        DB::table('request_offer_previews')->whereIn('offer_id',
            RequestOffer::select('id')->where('request_id', $requestId))->delete();
        RequestOffer::where('request_id', $requestId)->where('status', 'pending')
            ->update(['status' => 'rejected', 'reject_reason' => $reason, 'decided_at' => now()]);
    }
}
