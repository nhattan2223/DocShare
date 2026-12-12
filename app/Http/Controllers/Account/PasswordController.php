<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** Q2: đổi mật khẩu tự nguyện cho Admin/Manager */
class PasswordController extends Controller
{
    public function edit() { return view('account.password'); }

    public function update(Request $r)
    {
        $user = $r->user();
        if ($user->password === null) return back()->withErrors('Tài khoản này không dùng mật khẩu.');

        $data = $r->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ]);
        if (!Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);
        }
        $user->forceFill(['password' => $data['password']])->save();   // cast 'hashed'
        return back()->with('status', 'Đã đổi mật khẩu.');
    }
}
