<?php

namespace App\Mail;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

class GmailApiTransport extends AbstractTransport
{
    public function __construct(private array $c)
    {
        parent::__construct();
    }

    private function token(bool $fresh = false): string
    {
        if ($fresh) Cache::forget('gmail_access_token');
        return Cache::remember('gmail_access_token', 3000, function () {
            return Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'client_id'     => $this->c['client_id'],
                'client_secret' => $this->c['client_secret'],
                'refresh_token' => $this->c['refresh_token'],
                'grant_type'    => 'refresh_token',
            ])->throw()->json('access_token');
        });
    }

    protected function doSend(SentMessage $message): void
    {
        $raw = rtrim(strtr(base64_encode($message->toString()), '+/', '-_'), '=');
        $url = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send';

        $res = Http::withToken($this->token())->timeout(20)->post($url, ['raw' => $raw]);
        if ($res->status() === 401) {            // token hết hạn: lấy token mới và thử lại 1 lần
            $res = Http::withToken($this->token(true))->timeout(20)->post($url, ['raw' => $raw]);
        }
        $res->throw();
    }

    public function __toString(): string
    {
        return 'gmail';
    }
}
