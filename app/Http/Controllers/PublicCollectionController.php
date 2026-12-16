<?php

namespace App\Http\Controllers;

use App\Models\{Collection, User};

class PublicCollectionController extends Controller
{
    /** /c/{token}: chỉ bộ sưu tập public, khách xem được; private hoặc sai token trả 404. Xem không có nghĩa là tải được. */
    public function show(string $token)
    {
        $c = Collection::with('user:id,name')->where('share_token', $token)->where('visibility', 'public')->firstOrFail();
        $docs = $c->documents()->where('documents.status', 'approved')       // tài liệu bị gỡ/xóa không hiện ra ngoài
            ->with(['course:id,name', 'university:id,name,short_name', 'firstPreview'])
            ->orderByPivot('created_at', 'desc')->orderByDesc('documents.id')->paginate(12);
        return view('collections.public', ['c' => $c, 'docs' => $docs]);
    }

    /** B6: danh sách bộ sưu tập công khai của một người dùng */
    public function userCollections(User $user)
    {
        abort_unless($user->role === 'user', 404);
        $items = Collection::where('user_id', $user->id)->where('visibility', 'public')
            ->with(['coverDocuments' => fn ($q) => $q->where('documents.status', 'approved')->with('firstPreview')])
            ->withCount(['documents as approved_count' => fn ($q) => $q->where('documents.status', 'approved')])
            ->latest('id')->get();
        return view('collections.user-list', ['owner' => $user, 'items' => $items]);
    }
}
