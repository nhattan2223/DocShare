<?php

namespace App\Services;

use App\Exceptions\DocumentException;
use Illuminate\Http\UploadedFile;
use ZipArchive;

/** Kiểm tra file tải lên: dung lượng, đuôi, định dạng THẬT, tính SHA-256 */
class FileInspector
{
    public const MIME = [
        'pdf'  => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    /** @return array{ext:string,mime:string,size:int,hash:string} */
    public function inspect(UploadedFile $file): array
    {
        if (!$file->isValid()) throw new DocumentException('Tải file lên không thành công.');

        $size = (int) $file->getSize();
        if ($size <= 0) throw new DocumentException('File rỗng.');
        if ($size > config('docshare.max_file_bytes')) throw new DocumentException('File vượt quá 20 MB.');

        $declared = strtolower($file->getClientOriginalExtension());
        if (!isset(self::MIME[$declared])) throw new DocumentException('Chỉ hỗ trợ file PDF, DOCX, PPTX.');

        $path = $file->getRealPath();
        $real = $this->detect($path);
        if ($real === null) throw new DocumentException('Nội dung file không phải PDF, DOCX hoặc PPTX hợp lệ.');
        if ($real !== $declared) throw new DocumentException("File có đuôi .{$declared} nhưng nội dung thực là .{$real}.");

        return ['ext' => $real, 'mime' => self::MIME[$real], 'size' => $size, 'hash' => hash_file('sha256', $path)];
    }

    private function detect(string $path): ?string
    {
        $fh = fopen($path, 'rb');
        $head = (string) fread($fh, 8);
        fclose($fh);

        if (str_starts_with($head, '%PDF-')) {
            return (new \finfo(FILEINFO_MIME_TYPE))->file($path) === 'application/pdf' ? 'pdf' : null;
        }
        if (!str_starts_with($head, "PK\x03\x04")) return null;

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) return null;
        try {
            if ($zip->numFiles > config('docshare.zip_max_entries')) return null;
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $total += (int) ($zip->statIndex($i)['size'] ?? 0);
                if ($total > config('docshare.zip_max_unpacked')) return null;      // zip bomb
            }
            if ($zip->locateName('[Content_Types].xml') === false) return null;
            if ($zip->locateName('word/document.xml') !== false) return 'docx';
            if ($zip->locateName('ppt/presentation.xml') !== false) return 'pptx';
            return null;
        } finally {
            $zip->close();
        }
    }
}
