<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /** V5: đọc ADMIN_EMAIL và ADMIN_PASSWORD từ .env (chỉ đặt ở máy local khi chạy seeder) */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL'); $pass = env('ADMIN_PASSWORD');
        if (!$email || !$pass) { $this->command->error('Thiếu ADMIN_EMAIL hoặc ADMIN_PASSWORD'); return; }

        User::updateOrCreate(['email' => mb_strtolower($email)], [
            'name' => 'Administrator', 'password' => $pass,          // cast 'hashed' tự băm
            'role' => 'admin', 'status' => 'active', 'balance' => 0, 'email_verified_at' => now(),
        ]);
    }
}
