<?php

namespace App\Policies;

use App\Models\{Document, Unlock, User};
use Illuminate\Auth\Access\Response;

class DocumentPolicy
{
    /** Xem trang chi tiết: approved ai cũng xem được (kể cả khách); trạng thái khác chỉ tác giả, người khác nhận 404 */
    public function view(?User $u, Document $d): Response|bool
    {
        if ($d->status === 'approved') return true;
        if ($u && $d->user_id === $u->id) return true;
        return Response::denyAsNotFound();
    }

    /** Tải file gốc. Điều kiện "đã mở khóa" sẽ được thêm khi làm phần mở khóa. */
    public function download(User $u, Document $d): bool
    {
        if ($d->user_id === $u->id) return true;                        // tác giả: mọi trạng thái
        if ($u->role === 'admin') return true;
        // Đã mở khóa và tài liệu còn approved (tài liệu bị gỡ thì mất quyền tải, không hoàn điểm)
        if ($d->status === 'approved' && Unlock::where('user_id', $u->id)->where('document_id', $d->id)->exists()) return true;
        return $u->role === 'manager' && $d->university_id !== null && $d->university_id === $u->university_id;
    }

    /** Duyệt/từ chối: chỉ tài liệu pending; Admin tất cả, Manager chỉ tài liệu thuộc trường mình (chế độ C chỉ Admin) */
    public function review(User $u, Document $d): Response|bool
    {
        if ($u->role === 'admin') return $d->status === 'pending';
        if ($u->role !== 'manager' || $d->university_id === null || $d->university_id !== $u->university_id) {
            return Response::denyAsNotFound();
        }
        return $d->status === 'pending';
    }

    /** Xem tài liệu trong giao diện quản lý */
    public function manage(User $u, Document $d): Response|bool
    {
        if ($u->role === 'admin') return true;
        if ($u->role === 'manager' && $d->university_id !== null && $d->university_id === $u->university_id) return true;
        return Response::denyAsNotFound();
    }

    /** AA2: tác giả và Admin sửa tiêu đề/mô tả (tài liệu đã gỡ thì không sửa) */
    public function update(User $u, Document $d): Response|bool
    {
        if ($u->role !== 'admin' && $d->user_id !== $u->id) return Response::denyAsNotFound();
        return $d->status !== 'removed';
    }

    /** AA1: tác giả xóa tài liệu pending/rejected chưa có ai mở khóa */
    public function delete(User $u, Document $d): Response|bool
    {
        if ($d->user_id !== $u->id) return Response::denyAsNotFound();
        return in_array($d->status, ['pending', 'rejected'], true)
            && !Unlock::where('document_id', $d->id)->exists();
    }

    /** K3: tạo lại ảnh xem trước khi thất bại (tác giả hoặc Admin) */
    public function regeneratePreview(User $u, Document $d): Response|bool
    {
        if ($u->role !== 'admin' && $d->user_id !== $u->id) return Response::denyAsNotFound();
        return $d->preview_status === 'failed';
    }
}
