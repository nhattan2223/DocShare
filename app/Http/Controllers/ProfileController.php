<?php

namespace App\Http\Controllers;

use App\Models\CreditTransaction;
use Illuminate\Http\Request;

/** AG1: trang cá nhân chỉ gồm thông tin cá nhân, số điểm và lịch sử điểm */
class ProfileController extends Controller
{
    public function show(Request $r)
    {
        $user = $r->user();
        $tx = CreditTransaction::where('user_id', $user->id)
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20, ['*'], 'history')->fragment('history');
        return view('profile.show', ['user' => $user, 'transactions' => $tx]);
    }

    /** Giữ route cũ /profile/credits, chuyển về trang cá nhân */
    public function credits()
    {
        return redirect()->to(route('profile') . '#history');
    }
}
