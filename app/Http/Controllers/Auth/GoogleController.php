<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SignupBonusService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{Auth, DB};
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect() { return Socialite::driver('google')->redirect(); }

    public function callback(SignupBonusService $bonus)
    {
        try { $g = Socialite::driver('google')->user(); }
        catch (\Throwable $e) { return redirect()->route('login')->withErrors(['email' => 'Đăng nhập Google thất bại.']); }

        $verified = $g->user['email_verified'] ?? $g->user['verified_email'] ?? false;
        if (!$g->getEmail() || !$verified)
            return redirect()->route('login')->withErrors(['email' => 'Email Google chưa được xác minh.']);

        $email = mb_strtolower($g->getEmail());
        $user = User::where('google_id', $g->getId())->first();

        if (!$user) {
            if (User::where('email', $email)->exists())     // A2, C1(b): không liên kết, không tạo tài khoản thứ hai
                return redirect()->route('login')->withErrors(['email' => 'Email này đã đăng ký thường, hãy đăng nhập bằng mật khẩu.']);

            try {
                $user = DB::transaction(function () use ($g, $email, $bonus) {
                    $u = User::create([
                        'name' => mb_substr($g->getName() ?: $email, 0, 100), 'email' => $email,
                        'google_id' => $g->getId(), 'password' => null,
                        'role' => 'user', 'balance' => 0, 'status' => 'active', 'email_verified_at' => now(),
                    ]);
                    $bonus->grant($u);                        // +20 ngay (A3)
                    return $u;
                });
            } catch (QueryException $e) {
                if ((string) $e->getCode() !== '23000') throw $e;
                return redirect()->route('login')->withErrors(['email' => 'Không thể tạo tài khoản, hãy thử lại.']);
            }
        }

        if ($user->status === 'locked') return redirect()->route('login')->withErrors(['email' => 'Tài khoản đã bị khóa.']);

        Auth::login($user, true);
        request()->session()->regenerate();
        return redirect()->intended($user->homeUrl());
    }
}
