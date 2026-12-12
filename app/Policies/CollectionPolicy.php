<?php

namespace App\Policies;

use App\Models\{Collection, User};
use Illuminate\Auth\Access\Response;

class CollectionPolicy
{
    /** Tạo, sửa, xóa, thêm/bớt tài liệu, xem bộ sưu tập private: chỉ chủ sở hữu; người khác nhận 404 */
    public function manage(User $u, Collection $c): Response|bool
    {
        return $u->id === $c->user_id ? true : Response::denyAsNotFound();
    }
}
