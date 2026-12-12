<?php

namespace App\Services;

use App\Models\UserNotification;

class NotificationService
{
    public function send(int $userId, string $type, string $title, string $message, array $data = []): UserNotification
    {
        return UserNotification::create([
            'user_id' => $userId, 'type' => $type, 'title' => mb_substr($title, 0, 191),
            'message' => mb_substr($message, 0, 500), 'data' => $data ?: null,
        ]);
    }
}
