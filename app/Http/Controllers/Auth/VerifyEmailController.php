<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SignupBonusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerifyEmailController extends Controller
{
    /** Không cần đăng nhập (chưa xác minh thì chưa đăng nhập được); link có chữ ký, hạn 60 phút */
    public function verify(Request $r, int $id, string $hash, SignupBonusService $bonus)
    {
        $user = User::find($id);
        if (!$user || !hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return redirect()->route('verification.notice')->withErrors(['email' => 'Link xác minh không hợp lệ.']);
        }
        if ($user->isGoogleAccount()) return redirect()->route('login');

        DB::transaction(function () use ($user, $bonus) {
            $u = User::whereKey($user->id)->lockForUpdate()->first();
            if ($u->email_verified_at === null) $u->forceFill(['email_verified_at' => now()])->save();
            $bonus->grant($u);                            // key signup:{id}: bấm lại link không cộng lại
        });

        return redirect()->route('login')->with('status', 'Xác minh email thành công, bạn có thể đăng nhập.');
    }

    public function notice() { return view('auth.verify-notice'); }

    public function resend(Request $r)
    {
        $r->validate(['email' => ['required', 'email']]);
        $user = User::where('email', mb_strtolower(trim($r->email)))->first();
        if ($user && !$user->isGoogleAccount() && $user->email_verified_at === null) {
            $user->sendEmailVerificationNotification();
        }
        return back()->with('status', 'Nếu email hợp lệ và chưa xác minh, chúng tôi đã gửi lại link.');   // cùng một thông báo
    }
}
