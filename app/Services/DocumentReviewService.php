<?php

namespace App\Services;

use App\Exceptions\ReviewException;
use App\Models\{Course, CreditTransaction, Document, DocumentPreview, Unlock, University, User};
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{DB, Gate, Log};

class DocumentReviewService
{
    public function __construct(
        private CreditService $credit,
        private NotificationService $notify,
        private AuditService $audit,
        private StorageService $storage,
    ) {}

    private function norm(?string $v): ?string
    {
        $v = preg_replace('/\s+/u', ' ', trim((string) $v));
        return $v === '' ? null : $v;
    }

    /** Gợi ý hiển thị cho người duyệt: sẽ gộp vào trường/học phần nào (O3) */
    public function hints(Document $doc): array
    {
        $uni = $doc->university_id
            ? University::find($doc->university_id)
            : ($doc->custom_university_name ? $this->findUniversity($this->norm($doc->custom_university_name)) : null);
        $course = ($uni && $doc->custom_course_name)
            ? Course::where('university_id', $uni->id)->where('name', $this->norm($doc->custom_course_name))->first() : null;
        return ['university' => $uni, 'course' => $course];
    }

    private function findUniversity(?string $name): ?University
    {
        if (!$name) return null;
        // Collation utf8mb4_unicode_ci: không phân biệt hoa/thường và dấu
        return University::where('name', $name)->orWhere('short_name', $name)->first();
    }

    /** Duyệt (Manager và Admin dùng chung). Một transaction. */
    public function approve(User $actor, int $docId, array $in): array
    {
        $r = DB::transaction(function () use ($actor, $docId, $in) {
            $doc = Document::whereKey($docId)->lockForUpdate()->firstOrFail();   // 2 người duyệt cùng lúc: người sau thấy status đã đổi
            Gate::forUser($actor)->authorize('review', $doc);

            $uniCreated = false;
            if ($doc->university_id) {
                $uni = University::findOrFail($doc->university_id);
            } else {
                [$uni, $uniCreated] = $this->resolveUniversity($doc, $in);        // chỉ Admin tới được đây (policy)
            }
            if ($uni->status !== 'active') throw new ReviewException('Trường đang ngừng hoạt động, chưa thể duyệt.');   // E3

            [$course, $merged] = $this->resolveCourse($uni, $doc, $in);

            // custom_* giữ nguyên để lưu vết (O2)
            $doc->update([
                'university_id' => $uni->id, 'course_id' => $course->id, 'status' => 'approved',
                'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'approved_at' => now(),
            ]);

            $this->credit->apply($doc->user_id, config('points.doc_approved'), 'document_approved',
                "doc_approved:{$doc->id}", 'document', $doc->id, "Tài liệu được duyệt: {$doc->title}");

            return compact('doc', 'uni', 'course', 'merged', 'uniCreated');
        });

        $doc = $r['doc'];
        $this->notify->send($doc->user_id, 'document_approved', 'Tài liệu đã được duyệt',
            "Tài liệu \"{$doc->title}\" đã được duyệt, bạn nhận +" . config('points.doc_approved') . ' điểm.',
            ['document_id' => $doc->id, 'url' => "/documents/{$doc->id}"]);
        return $r;
    }

    /** O4: người duyệt được sửa tên trước khi lưu; trùng tên thì gộp tự động (O3) */
    private function resolveUniversity(Document $doc, array $in): array
    {
        $name = $this->norm($in['university_name'] ?? null) ?? $this->norm($doc->custom_university_name);
        if (!$name) throw new ReviewException('Thiếu tên trường.');

        if ($existing = $this->findUniversity($name)) return [$existing, false];

        try {
            return [University::create([
                'name' => $name, 'short_name' => $this->norm($in['short_name'] ?? null), 'status' => 'active',
            ]), true];
        } catch (QueryException $e) {
            if ((string) $e->getCode() !== '23000') throw $e;
            if ($existing = $this->findUniversity($name)) return [$existing, false];    // người khác vừa tạo
            throw new ReviewException('Tên viết tắt đã được trường khác sử dụng.');
        }
    }

    private function resolveCourse(University $uni, Document $doc, array $in): array
    {
        $name = $this->norm($in['course_name'] ?? null) ?? $this->norm($doc->custom_course_name);
        if (!$name) throw new ReviewException('Thiếu tên học phần.');

        // Không lọc theo status: học phần inactive vẫn được gộp (O3a)
        if ($existing = Course::where('university_id', $uni->id)->where('name', $name)->first()) return [$existing, true];

        if (empty($in['subject_id'])) throw new ReviewException('Học phần mới: vui lòng chọn môn học chung.');

        try {
            return [Course::create([
                'university_id' => $uni->id, 'subject_id' => (int) $in['subject_id'], 'name' => $name, 'status' => 'active',
            ]), false];
        } catch (QueryException $e) {
            if ((string) $e->getCode() !== '23000') throw $e;
            return [Course::where('university_id', $uni->id)->where('name', $name)->firstOrFail(), true];
        }
    }

    /** F1: từ chối được kể cả khi trường inactive. Không ghi audit_logs (O6). */
    public function reject(User $actor, int $docId, string $reason): void
    {
        $doc = DB::transaction(function () use ($actor, $docId, $reason) {
            $doc = Document::whereKey($docId)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('review', $doc);
            $doc->update(['status' => 'rejected', 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'reject_reason' => $reason]);
            return $doc;
        });
        $this->notify->send($doc->user_id, 'document_rejected', 'Tài liệu bị từ chối',
            "Tài liệu \"{$doc->title}\" bị từ chối: {$reason}", ['document_id' => $doc->id, 'url' => '/documents/mine']);
    }

    /** Gỡ tài liệu vi phạm (chỉ Admin, chỉ tài liệu approved): thu hồi min(2, balance) nếu từng được +2 */
    public function remove(User $admin, int $docId, string $reason): void
    {
        $doc = DB::transaction(function () use ($admin, $docId, $reason) {
            $doc = Document::whereKey($docId)->lockForUpdate()->firstOrFail();
            if ($admin->role !== 'admin') throw new ReviewException('Chỉ Admin mới gỡ được tài liệu.');
            if ($doc->status !== 'approved') throw new ReviewException('Chỉ gỡ được tài liệu đang hiển thị.');

            $doc->update(['status' => 'removed', 'removed_by' => $admin->id, 'removed_at' => now(), 'removed_reason' => $reason]);
            $this->revokeReward($doc, $admin, 'Thu hồi do tài liệu vi phạm');
            $this->audit->log('document.remove', 'document', $doc->id, ['reason' => $reason]);
            return $doc;
        });
        // Không thu hồi +2 từ lượt mở khóa, không hoàn 5 điểm (B5)
        $this->notify->send($doc->user_id, 'document_removed', 'Tài liệu đã bị gỡ',
            "Tài liệu \"{$doc->title}\" bị gỡ: {$reason}", ['url' => '/documents/mine']);
    }

    /** Xóa hẳn (chỉ Admin): chặn nếu đã có người mở khóa (O7) */
    public function destroy(User $admin, int $docId): void
    {
        [$doc, $file, $previews] = DB::transaction(function () use ($admin, $docId) {
            $doc = Document::whereKey($docId)->lockForUpdate()->firstOrFail();   // cùng khóa với UnlockService
            if ($admin->role !== 'admin') throw new ReviewException('Chỉ Admin mới xóa được tài liệu.');
            if (Unlock::where('document_id', $doc->id)->exists())
                throw new ReviewException('Đã có người mở khóa, chỉ có thể gỡ chứ không xóa hẳn.');

            $previews = DocumentPreview::where('document_id', $doc->id)->pluck('image_path')->all();
            $this->revokeReward($doc, $admin, 'Thu hồi do tài liệu bị xóa');     // P2: thu hồi min(2, balance); key revoke:{id} nên không trừ hai lần
            $this->audit->log('document.delete', 'document', $doc->id,
                ['title' => $doc->title, 'user_id' => $doc->user_id, 'status' => $doc->status]);
            $doc->delete();                                                       // views, ratings, previews, collection_documents xóa theo cascade
            return [$doc, $doc->file_path, $previews];
        });

        $this->notify->send($doc->user_id, 'document_deleted', 'Tài liệu đã bị xóa',
            "Tài liệu \"{$doc->title}\" đã bị Admin xóa.", ['url' => '/documents/mine']);

        try {                                                                     // xóa file SAU khi commit
            $this->storage->delete(config('supabase.bucket_private'), $file);
            foreach ($previews as $p) $this->storage->delete(config('supabase.bucket_public'), $p);
        } catch (\Throwable $e) {
            Log::warning('Orphan files after admin delete', ['file' => $file, 'err' => $e->getMessage()]);
        }
    }

    /** Q1: Admin sửa tiêu đề/mô tả khi người dùng liên hệ; có ghi audit_logs */
    public function adminUpdate(User $admin, Document $doc, array $in): void
    {
        DB::transaction(function () use ($admin, $doc, $in) {
            $before = $doc->only('title', 'description');
            $doc->update(['title' => $in['title'], 'description' => $in['description'] ?? null]);
            $this->audit->log('document.update', 'document', $doc->id, ['before' => $before, 'after' => $in]);
        });
    }

    /** Q3: trừ min(2, balance), chỉ khi từng được +2 */
    private function revokeReward(Document $doc, User $admin, string $note): void
    {
        if (!CreditTransaction::where('idempotency_key', "doc_approved:{$doc->id}")->exists()) return;
        $this->credit->apply($doc->user_id, -config('points.doc_approved'), 'revoke', "revoke:{$doc->id}",
            'document', $doc->id, $note, createdBy: $admin->id, clampToZero: true);
    }
}
