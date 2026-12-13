<?php

namespace App\Services;

use App\Exceptions\PreviewException;
use App\Models\{Document, DocumentPreview};
use Illuminate\Support\Facades\{DB, File, Log};
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class PreviewService
{
    public function __construct(private StorageService $storage) {}

    public function generate(Document $doc): void
    {
        $this->render($doc->file_path, $doc->extension,
            fn ($pages, $images) => $this->replacePreviews($doc->id, $pages, $images));
    }

    /** Các ảnh chỉ tồn tại trong thư mục tạm trong lúc callback chạy. */
    public function render(string $path, string $extension, callable $consume): void
    {
        $work = storage_path('app/tmp/preview-' . Str::uuid());
        File::ensureDirectoryExists($work);

        try {
            // 1. Tải file gốc từ bucket private
            $src = "{$work}/source.{$extension}";
            $this->storage->download(config('supabase.bucket_private'), $path, $src);

            // 2. DOCX/PPTX -> PDF bằng LibreOffice (mỗi job một profile riêng, HOME riêng)
            $pdf = $src;
            if ($extension !== 'pdf') {
                $profile = str_replace('\\', '/', $work) . '/lo-profile';
                $profileUrl = 'file:///' . str_replace(' ', '%20', ltrim($profile, '/'));
                $this->run(['soffice', '--headless', '--norestore',
                    '-env:UserInstallation=' . $profileUrl,
                    '--convert-to', 'pdf', '--outdir', $work, $src], 120, ['HOME' => $work]);
                $pdf = "{$work}/source.pdf";
                if (!is_file($pdf)) throw new PreviewException('Không chuyển được sang PDF.');
            }

            // 3. Đếm trang
            $info = $this->run(['pdfinfo', $pdf], 30)->getOutput();
            preg_match('/^Pages:\s+(\d+)/m', $info, $m);
            $pages = (int) ($m[1] ?? 0);
            if ($pages < 1) throw new PreviewException('Không đọc được số trang.');

            // 4. Tách tối đa 2 trang đầu, rộng 800px
            $this->run(['pdftoppm', '-f', '1', '-l', '2', '-png',
                '-scale-to-x', '800', '-scale-to-y', '-1', $pdf, "{$work}/page"], 60);

            // 5. PNG -> WebP bằng GD (tên file pdftoppm phụ thuộc số trang nên dùng glob + sắp xếp)
            $pngs = glob("{$work}/page-*.png") ?: [];
            natsort($pngs);
            $webps = [];
            foreach (array_values($pngs) as $i => $png) {
                $im = @imagecreatefrompng($png);
                if (!$im) throw new PreviewException('Không đọc được ảnh trang ' . ($i + 1));
                $out = "{$work}/p" . ($i + 1) . '.webp';
                imagewebp($im, $out, 75);
                imagedestroy($im);
                $webps[$i + 1] = $out;
            }
            if (!$webps) throw new PreviewException('Không tạo được ảnh xem trước.');

            // 6. Upload và ghi DB
            $consume($pages, $webps);
        } finally {
            File::deleteDirectory($work);     // luôn dọn file tạm, kể cả khi lỗi
        }
    }

    /** K2, K5: thư mục uuid mới mỗi lần sinh, thay toàn bộ ảnh cũ trong một transaction */
    private function replacePreviews(int $docId, int $pages, array $webps): void
    {
        $bucket = config('supabase.bucket_public');
        $folder = (string) Str::uuid();
        $uploaded = [];

        try {
            foreach ($webps as $n => $file) {
                $path = "{$folder}/{$n}.webp";
                $this->storage->put($bucket, $path, $file, 'image/webp');
                $uploaded[$n] = $path;
            }

            $old = DB::transaction(function () use ($docId, $pages, $uploaded) {
                $doc = Document::whereKey($docId)->lockForUpdate()->first();
                if (!$doc) return null;                                   // tài liệu đã bị xóa trong lúc chạy

                $old = DocumentPreview::where('document_id', $docId)->pluck('image_path')->all();
                DocumentPreview::where('document_id', $docId)->delete();
                foreach ($uploaded as $n => $path) {
                    DocumentPreview::create(['document_id' => $docId, 'page_number' => $n, 'image_path' => $path]);
                }
                $doc->forceFill(['page_count' => $pages, 'preview_status' => 'ready'])->saveQuietly();
                return $old;
            });
        } catch (\Throwable $e) {
            $this->deleteQuietly($bucket, $uploaded);                     // dọn ảnh mới nếu lỗi
            throw $e;
        }

        if ($old === null) { $this->deleteQuietly($bucket, $uploaded); return; }
        $this->deleteQuietly($bucket, $old);                              // xóa ảnh cũ sau khi commit
    }

    private function deleteQuietly(string $bucket, array $paths): void
    {
        foreach ($paths as $p) {
            try { $this->storage->delete($bucket, $p); }
            catch (\Throwable $e) { Log::warning('Preview cleanup failed', ['path' => $p, 'err' => $e->getMessage()]); }
        }
    }

    /** Chạy lệnh ngoài bằng MẢNG tham số (không ghép chuỗi shell) */
    private function run(array $cmd, int $timeout, array $env = []): Process
    {
        $p = new Process($cmd, null, $env ?: null, null, $timeout);
        $p->run();
        if (!$p->isSuccessful()) {
            throw new PreviewException($cmd[0] . ' lỗi: ' . mb_substr(trim($p->getErrorOutput() ?: $p->getOutput()), 0, 300));
        }
        return $p;
    }
}
