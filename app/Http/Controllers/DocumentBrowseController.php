<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\CleansInput;
use App\Models\{Course, Document, DocumentRating, Unlock, University};
use App\Services\{DocumentViewService, RecommendationService, StorageService};
use Illuminate\Http\Request;

class DocumentBrowseController extends Controller
{
    use CleansInput;

    public function index(Request $r, RecommendationService $recommendations)
    {
        $this->clean($r, ['q']);

        $docs = Document::approved()
            ->with(['author:id,name', 'course:id,name,code', 'university:id,name,short_name', 'firstPreview'])
            ->when($r->integer('university_id'), fn ($q, $v) => $q->where('university_id', $v))
            ->when($r->integer('course_id'), fn ($q, $v) => $q->where('course_id', $v))
            ->when($r->q, function ($q, $v) {
                $like = $this->like($v);
                $q->where(function ($w) use ($like) {
                    $w->where('title', 'like', $like)
                        ->orWhereHas('course', fn ($c) => $c->where('name', 'like', $like)->orWhere('code', 'like', $like));
                });
            })
            ->when($r->sort === 'newest',
                fn ($q) => $q->orderByDesc('approved_at')->orderByDesc('id'),
                fn ($q) => $q->orderByDesc('quality_score')->orderByDesc('id'))
            ->paginate(10)->appends($r->only(['q', 'university_id', 'course_id', 'sort']));

        return view('documents.index', [
            'docs' => $docs,
            'recommended' => $recommendations->forUser($r->user()),
            'courses' => Course::orderBy('name')->get(['id', 'university_id', 'name', 'code', 'status']),
            // Bộ lọc gồm cả trường ngừng hoạt động vì tài liệu của trường vẫn xem được.
            'universities' => University::orderBy('name')->get(['id', 'name', 'short_name', 'status']),
        ]);
    }

    public function show(Request $r, Document $document, DocumentViewService $views, StorageService $storage)
    {
        $this->authorize('view', $document);

        if ($views->record($document, $r->user())) $document->refresh();   // số lượt xem hiển thị đúng ngay

        $document->load(['author:id,name', 'university:id,name,short_name', 'course.subject:id,name', 'previews']);
        $user = $r->user();
        $unlocked = $user && Unlock::where('user_id', $user->id)->where('document_id', $document->id)->exists();

        $myCollections = ($user && $user->role === 'user')
            ? \App\Models\Collection::where('user_id', $user->id)->orderBy('name')
                ->withExists(['documents as has_doc' => fn ($q) => $q->where('documents.id', $document->id)])->get(['id', 'name'])
            : collect();

        return view('documents.show', [
            'myCollections' => $myCollections,
            // Nhận xét công khai kèm tên người đánh giá, mới nhất trước, 10 mỗi trang
            'reviews' => DocumentRating::with('user:id,name')->where('document_id', $document->id)
                ->whereNotNull('review_text')->latest('updated_at')->paginate(10, ['*'], 'reviews')->fragment('reviews'),
            'myRating' => $unlocked ? DocumentRating::where('document_id', $document->id)->where('user_id', $user->id)->first() : null,
            'doc' => $document,
            'previewUrls' => $document->previews->map(fn ($p) => $storage->publicUrl(config('supabase.bucket_public'), $p->image_path)),
            'isAuthor' => $user && $user->id === $document->user_id,
            'unlocked' => $unlocked,
        ]);
    }

    /** Học phần của một trường cho ô lọc (gồm cả học phần ngừng hoạt động) */
    public function allCourseOptions(University $university)
    {
        return response()->json(
            Course::where('university_id', $university->id)->orderBy('name')->get(['id', 'name', 'code', 'status'])
        );
    }
}
