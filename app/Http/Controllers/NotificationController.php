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

    /** Bấm vào thông báo: đánh dấu đã đọc rồi chuyển tới đường dẫn nội bộ */
    public function open(Request $r, int $id)
    {
        $n = UserNotification::where('id', $id)->where('user_id', $r->user()->id)->firstOrFail();   // không đọc được thông báo của người khác
        if ($n->read_at === null) $n->update(['read_at' => now()]);
        return redirect($this->safeUrl($n->data['url'] ?? null, $r) ?? route('notifications.index'));
    }

    public function readAll(Request $r)
    {
        UserNotification::where('user_id', $r->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        return back()->with('status', 'Đã đánh dấu tất cả là đã đọc.');
    }

    /** Chỉ chấp nhận đường dẫn nội bộ (bắt đầu bằng "/" hoặc cùng host), không tin URL tùy ý */
    private function safeUrl(mixed $url, Request $r): ?string
    {
        if (!is_string($url) || $url === '') return null;
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) return $url;
        $p = parse_url($url);
        if (($p['host'] ?? null) === $r->getHost()) return ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '');
        return null;
    }
}
