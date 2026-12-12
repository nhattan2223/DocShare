<?php

namespace App\Services;

use App\Exceptions\DocumentException;
use App\Models\{Document, DocumentPreview, Unlock, User};
use Illuminate\Support\Facades\{DB, Log};

class DocumentManageService
{
    public function __construct(private StorageService $storage, private AuditService $audit) {}

    public function delete(User $user, int $docId): void
    {
        [$file, $previews] = DB::transaction(function () use ($user, $docId) {
            // Khóa dòng tài liệu, cùng khóa với UnlockService nên không vừa bị mở khóa vừa bị xóa
            $doc = Document::whereKey($docId)->lockForUpdate()->firstOrFail();

            if ($doc->user_id !== $user->id) throw new DocumentException('Bạn không có quyền xóa tài liệu này.');
            if (!in_array($doc->status, ['pending', 'rejected'], true))
                throw new DocumentException('Chỉ xóa được tài liệu đang chờ duyệt hoặc bị từ chối.');
            if (Unlock::where('document_id', $doc->id)->exists())
                throw new DocumentException('Tài liệu đã có người mở khóa, không thể xóa.');

            $previews = DocumentPreview::where('document_id', $doc->id)->pluck('image_path')->all();
            $this->audit->log('document.delete', 'document', $doc->id,
                ['title' => $doc->title, 'status' => $doc->status, 'by' => 'author']);

            $doc->delete();   // previews, views, ratings, collection_documents xóa theo cascade
            // Tài liệu pending/rejected chưa từng được +2 nên không có điểm cần thu hồi
            return [$doc->file_path, $previews];
        });

        // Xóa file SAU khi commit; lỗi storage chỉ ghi log
        try {
            $this->storage->delete(config('supabase.bucket_private'), $file);
            foreach ($previews as $p) $this->storage->delete(config('supabase.bucket_public'), $p);
        } catch (\Throwable $e) {
            Log::warning('Orphan files after author delete', ['file' => $file, 'err' => $e->getMessage()]);
        }
    }
}
