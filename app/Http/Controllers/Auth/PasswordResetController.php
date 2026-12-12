<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController extends Controller
{
    public function requestForm() { return view('auth.forgot-password'); }

    public function sendLink(Request $r)
    {
        $r->validate(['email' => ['required', 'email']]);
        $user = User::where('email', mb_strtolower(trim($r->email)))->first();

        if ($user && $user->isGoogleAccount())
            return back()->withErrors(['email' => 'Email này đã đăng ký bằng Google, hãy dùng nút Đăng nhập Google.']);   // D5

        if ($user && $user->email_verified_at !== null) Password::sendResetLink(['email' => $user->email]);
        return back()->with('status', 'Nếu email tồn tại, chúng tôi đã gửi hướng dẫn đặt lại mật khẩu.');
    }

    public function resetForm(string $token) { return view('auth.reset-password', ['token' => $token]); }

    public function reset(Request $r)
    {
        $r->validate(['token' => 'required', 'email' => 'required|email',
                      'password' => ['required', 'confirmed', PasswordRule::min(8)]]);
        $status = Password::reset($r->only('email', 'password', 'password_confirmation', 'token'),
            function (User $u, string $pw) { $u->forceFill(['password' => $pw, 'remember_token' => Str::random(60)])->save(); });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Đã đặt lại mật khẩu.')
            : back()->withErrors(['email' => 'Link không hợp lệ hoặc đã hết hạn.']);
    }
}
