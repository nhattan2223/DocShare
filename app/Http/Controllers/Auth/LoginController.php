<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Hash};

class LoginController extends Controller
{
    public function show() { return view('auth.login'); }

    public function store(Request $r)
    {
        $cred = $r->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', mb_strtolower(trim($cred['email'])))->first();
        $fail = fn (string $m) => back()->withInput($r->only('email'))->withErrors(['email' => $m]);

        if ($user && $user->isGoogleAccount())
            return $fail('Email này đã đăng ký bằng Google, hãy dùng nút Đăng nhập Google.');          // D5
        if (!$user || !Hash::check($cred['password'], (string) $user->password))
            return $fail('Email hoặc mật khẩu không đúng.');
        if ($user->email_verified_at === null)
            return $fail('Vui lòng xác minh email trước khi đăng nhập.')->with('unverified_email', $user->email);   // C2
        if ($user->status === 'locked')
            return $fail('Tài khoản đã bị khóa.');

        Auth::login($user, $r->boolean('remember'));
        $r->session()->regenerate();
        return redirect()->intended($user->homeUrl());
    }

    public function destroy(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/');
    }
}
