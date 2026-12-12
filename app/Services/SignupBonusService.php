<?php

namespace App\Services;

use App\Models\User;

class SignupBonusService
{
    public function __construct(private CreditService $credit, private NotificationService $notify) {}

    /** Dùng chung cho xác minh email và đăng ký Google; key signup:{id} chống cộng trùng */
    public function grant(User $user): void
    {
        $tx = $this->credit->apply($user->id, config('points.signup'), 'signup_bonus', "signup:{$user->id}", note: 'Thưởng đăng ký');
        if ($tx) {
            $this->notify->send($user->id, 'signup_bonus', 'Chào mừng bạn!',
                'Bạn nhận +' . config('points.signup') . ' điểm thưởng đăng ký.', ['url' => '/profile']);
        }
    }
}
