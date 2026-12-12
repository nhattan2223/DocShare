<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** D3: xóa tài khoản đăng ký thường chưa xác minh email sau 30 ngày (tài khoản Google đã xác minh sẵn) */
class PurgeUnverifiedUsers extends Command
{
    protected $signature = 'users:purge-unverified';
    protected $description = 'Xóa tài khoản chưa xác minh email quá 30 ngày';

    public function handle(): int
    {
        $n = User::whereNull('email_verified_at')->whereNull('google_id')->where('role', 'user')
            ->where('created_at', '<', now()->subDays(30))->delete();
        $this->info("Đã xóa {$n} tài khoản chưa xác minh.");
        return self::SUCCESS;
    }
}
