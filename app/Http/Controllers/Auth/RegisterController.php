<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function show() { return view('auth.register'); }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email:rfc', 'max:191'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $email = mb_strtolower(trim($data['email']));

        if ($existing = User::where('email', $email)->first()) {
            return back()->withInput($r->only('name', 'email'))->withErrors([
                'email' => $existing->isGoogleAccount()
                    ? 'Email này đã đăng ký bằng Google, hãy dùng nút Đăng nhập Google.'
                    : 'Email đã được sử dụng.',
            ]);
        }

        try {
            $user = User::create([
                'name' => trim($data['name']), 'email' => $email, 'password' => $data['password'],
                'role' => 'user', 'balance' => 0, 'status' => 'active',
            ]);                                           // chưa xác minh, chưa +20 (A3)
        } catch (QueryException $e) {
            if ((string) $e->getCode() !== '23000') throw $e;
            return back()->withInput($r->only('name', 'email'))->withErrors(['email' => 'Email đã được sử dụng.']);
        }

        $user->sendEmailVerificationNotification();
        return redirect()->route('verification.notice')->with('email', $email);
    }
}
