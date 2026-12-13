<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $r)
    {
        $items = UserNotification::where('user_id', $r->user()->id)
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20);
        return view('notifications.index', compact('items'));
    }

    public function read(Request $r, int $id)
    {
        $n = UserNotification::where('id', $id)->where('user_id', $r->user()->id)->firstOrFail();   // không đọc được thông báo của người khác
        if ($n->read_at === null) $n->update(['read_at' => now()]);
        return back();
    }

    public function readAll(Request $r)
    {
        UserNotification::where('user_id', $r->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        return back()->with('status', 'Đã đánh dấu tất cả là đã đọc.');
    }
}
