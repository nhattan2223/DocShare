<?php

namespace App\Services;

use App\Exceptions\InsufficientCreditException;
use App\Models\{CreditTransaction, User};
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Nơi DUY NHẤT được thay đổi users.balance */
class CreditService
{
    /** @return CreditTransaction|null  null nếu key đã xử lý hoặc số điểm thực tế = 0 */
    public function apply(
        int $userId, int $amount, string $type, string $key,
        ?string $refType = null, ?int $refId = null, ?string $note = null,
        ?int $createdBy = null, bool $clampToZero = false
    ): ?CreditTransaction {
        if (CreditTransaction::where('idempotency_key', $key)->exists()) return null;

        try {
            return DB::transaction(function () use ($userId, $amount, $type, $key, $refType, $refId, $note, $createdBy, $clampToZero) {
                $user = User::whereKey($userId)->lockForUpdate()->firstOrFail();

                if (CreditTransaction::where('idempotency_key', $key)->exists()) return null;   // kiểm tra lại sau khi giữ khóa

                $new = $user->balance + $amount;
                if ($new < 0) {
                    if (!$clampToZero) throw new InsufficientCreditException();
                    $amount = -$user->balance;           // Q3: chỉ trừ tới 0 = min(2, balance)
                    $new = 0;
                }
                if ($amount === 0) return null;

                $user->forceFill(['balance' => $new])->save();

                return CreditTransaction::create([
                    'user_id' => $userId, 'amount' => $amount, 'balance_after' => $new,
                    'type' => $type, 'reference_type' => $refType, 'reference_id' => $refId,
                    'note' => $note, 'idempotency_key' => $key, 'created_by' => $createdBy,
                ]);
            });
        } catch (QueryException $e) {
            if ((string) $e->getCode() === '23000') return null;    // unique key: đã có người ghi trước
            throw $e;
        }
    }
}
