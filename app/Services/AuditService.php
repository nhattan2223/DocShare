<?php

namespace App\Services;

use App\Models\AuditLog;

class AuditService
{
    public function log(string $action, string $targetType, ?int $targetId, array $detail = []): void
    {
        AuditLog::create([
            'actor_id'    => auth()->id(),
            'action'      => $action,
            'target_type' => $targetType,
            'target_id'   => $targetId,
            'detail'      => $detail ?: null,
        ]);
    }
}
