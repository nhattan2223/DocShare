<?php

namespace App\Services;

use App\Exceptions\DocumentException;
use App\Models\{Course, Document, University, User};
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Cache, DB, Log};
use Illuminate\Support\Str;

class DocumentUploadService
{
    public function __construct(
        private FileInspector $inspector,
        private StorageService $storage,
        private CreditService $credit,
        private NotificationService $notify,
    ) {}

    public function create(User $user, array $data, UploadedFile $file): Document
    {
        if ($user->role !== 'user') throw new DocumentException('Chỉ người dùng mới được đăng tài liệu.');

        $info   = $this->inspector->inspect($file);          // dung lượng, định dạng thật, hash
        $target = $this->resolveTarget($data);                // chế độ A / B / C

        try {
            // Khóa theo user: hai request song song không lách được giới hạn mỗi ngày
            return Cache::lock("upload-limit:{$user->id}", 60)->block(10,
                fn () => $this->createLocked($user, $data, $file, $info, $target));
        } catch (LockTimeoutException) {
            throw new DocumentException('Hệ thống đang bận, vui lòng thử lại sau ít giây.');
        }
    }

    private function createLocked(User $user, array $data, UploadedFile $file, array $info, array $target): Document
    {
        $count = Document::where('user_id', $user->id)->where('created_at', '>=', now()->startOfDay())->count();
        if ($count >= config('docshare.daily_upload_limit')) {
            throw new DocumentException('Bạn đã đạt giới hạn ' . config('docshare.daily_upload_limit') . ' tài liệu mỗi ngày.');
        }

        try {
            return Cache::lock("doc-hash:{$info['hash']}", 60)->block(10,
                fn () => $this->createWithHash($user, $data, $file, $info, $target));
        } catch (LockTimeoutException) {
            throw new DocumentException('Hệ thống đang bận, vui lòng thử lại sau ít giây.');
        }
    }

    private function createWithHash(User $user, array $data, UploadedFile $file, array $info, array $target): Document
    {
        // D2: chỉ chặn nếu trùng với tài liệu pending/approved. Không nêu tên tài liệu trùng.
        if (Document::duplicateHash($info['hash'])->exists()) {
            throw new DocumentException('Tài liệu này đã có trên hệ thống.');
        }

        $path = $user->id . '/' . Str::uuid() . '.' . $info['ext'];
        try {
            $this->storage->put(config('supabase.bucket_private'), $path, $file->getRealPath(), $info['mime']);
        } catch (\Throwable $e) {
            Log::error('Upload to storage failed', ['err' => $e->getMessage()]);
            throw new DocumentException('Không thể lưu file lên hệ thống, vui lòng thử lại.');
        }

        try {
            $doc = DB::transaction(function () use ($user, $data, $file, $info, $target, $path) {
                $doc = Document::create($target + [
                    'user_id'        => $user->id,
                    'title'          => $data['title'],
                    'description'    => $data['description'] ?? null,
                    'approved_at'    => $target['status'] === 'approved' ? now() : null,
                    'file_path'      => $path,
                    'original_name'  => mb_substr($file->getClientOriginalName(), 0, 255),
                    'extension'      => $info['ext'],
                    'mime_type'      => $info['mime'],
                    'file_size'      => $info['size'],
                    'file_hash'      => $info['hash'],
                    'preview_status' => 'pending',
                ]);

                if ($doc->status === 'approved') {            // chế độ A: +2 ngay
                    $this->credit->apply($user->id, config('points.doc_approved'), 'document_approved',
                        "doc_approved:{$doc->id}", 'document', $doc->id, "Đăng tài liệu: {$doc->title}");
                }
                return $doc;
            });
        } catch (\Throwable $e) {
            try { $this->storage->delete(config('supabase.bucket_private'), $path); } catch (\Throwable) {}  // dọn file mồ côi
            throw $e;
        }

        if ($doc->status === 'approved') {                    // J1, K6: một thông báo gộp
            $this->notify->send($user->id, 'document_approved', 'Tài liệu đã được duyệt',
                "Tài liệu \"{$doc->title}\" đã được đăng, bạn nhận +" . config('points.doc_approved') . ' điểm.',
                ['document_id' => $doc->id, 'url' => "/documents/{$doc->id}"]);
        }

        \App\Jobs\GeneratePreviewJob::dispatch($doc->id);   // Phần 4: sau khi transaction đã commit
        return $doc;
    }

    /** Server tự kiểm tra lại, không tin dữ liệu từ trình duyệt */
    private function resolveTarget(array $d): array
    {
        $mode = $d['mode'] ?? '';

        if (isset($d['university_name'], $d['course_name'])) {
            $uni = University::active()->where('name', $d['university_name'])->first();
            $course = $uni?->courses()->active()->where('name', $d['course_name'])->first();

            return [
                'university_id' => $uni?->id,
                'course_id' => $course?->id,
                'custom_university_name' => $uni ? null : $d['university_name'],
                'custom_course_name' => $course ? null : $d['course_name'],
                'status' => $course ? 'approved' : 'pending',
            ];
        }

        if ($mode === 'existing') {
            $uni = University::active()->find($d['university_id'] ?? null);
            $course = Course::selectable()->find($d['course_id'] ?? null);
            if (!$uni || !$course || $course->university_id !== $uni->id) {
                throw new DocumentException('Trường hoặc học phần không hợp lệ hoặc đã ngừng hoạt động.');
            }
            return ['university_id' => $uni->id, 'course_id' => $course->id,
                    'custom_university_name' => null, 'custom_course_name' => null, 'status' => 'approved'];
        }

        if ($mode === 'new_course') {
            $uni = University::active()->find($d['university_id'] ?? null);
            if (!$uni) throw new DocumentException('Trường không hợp lệ hoặc đã ngừng hoạt động.');
            return ['university_id' => $uni->id, 'course_id' => null,
                    'custom_university_name' => null, 'custom_course_name' => $d['custom_course_name'], 'status' => 'pending'];
        }

        if ($mode === 'new_university') {
            return ['university_id' => null, 'course_id' => null,
                    'custom_university_name' => $d['custom_university_name'],
                    'custom_course_name' => $d['custom_course_name'], 'status' => 'pending'];
        }

        throw new DocumentException('Vui lòng chọn cách nhập trường và học phần.');
    }
}
