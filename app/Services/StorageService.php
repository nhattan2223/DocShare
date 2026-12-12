<?php

namespace App\Services;

use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** Gọi REST API của Supabase Storage bằng service_role key (chỉ chạy ở server) */
class StorageService
{
    private function base(): string
    {
        return rtrim((string) config('supabase.url'), '/') . '/storage/v1';
    }

    private function http(): PendingRequest
    {
        $key = config('supabase.service_key');
        return Http::withToken($key)->withHeaders(['apikey' => $key])->timeout(60);
    }

    private function enc(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    public function put(string $bucket, string $path, string $localFile, string $mime): void
    {
        $this->http()
            ->withBody(Utils::streamFor(fopen($localFile, 'rb')), $mime)
            ->withHeaders(['x-upsert' => 'false'])
            ->post("{$this->base()}/object/{$bucket}/{$this->enc($path)}")
            ->throw();
    }

    public function delete(string $bucket, string $path): void
    {
        if ($path === '') return;
        $this->http()->delete("{$this->base()}/object/{$bucket}/{$this->enc($path)}")->throw();
    }

    /** Link tải tạm thời cho bucket private */
    public function signedUrl(string $bucket, string $path, int $seconds = 60, ?string $download = null): string
    {
        $res = $this->http()
            ->post("{$this->base()}/object/sign/{$bucket}/{$this->enc($path)}", ['expiresIn' => $seconds])
            ->throw();
        $url = $this->base() . $res->json('signedURL');
        return $download ? $url . '&download=' . rawurlencode($download) : $url;
    }

    /** Tải file private về máy chủ (dùng cho job xem trước) */
    public function download(string $bucket, string $path, string $localPath): void
    {
        $url = $this->signedUrl($bucket, $path, 120);
        Http::timeout(60)->sink($localPath)->get($url)->throw();
    }

    public function publicUrl(string $bucket, string $path): string
    {
        return "{$this->base()}/object/public/{$bucket}/{$this->enc($path)}";
    }
}
