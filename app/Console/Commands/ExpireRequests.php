<?php

namespace App\Console\Commands;

use App\Services\DocumentRequestService;
use Illuminate\Console\Command;

class ExpireRequests extends Command
{
    protected $signature = 'requests:expire';
    protected $description = 'Chuyển các yêu cầu tài liệu quá hạn sang expired';

    public function handle(DocumentRequestService $svc): int
    {
        $this->info('Đã đóng ' . $svc->expireDue() . ' yêu cầu hết hạn.');
        return self::SUCCESS;
    }
}
