<?php

namespace App\Http\Controllers;

use App\Exceptions\RatingException;
use App\Http\Controllers\Concerns\CleansInput;
use App\Models\{Document, DocumentRating};
use App\Services\RatingService;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    use CleansInput;

    public function store(Request $r, Document $document, RatingService $svc)
    {
        $r->merge(['review_text' => ($t = trim((string) $r->input('review_text'))) === '' ? null : $t]);
        $data = $r->validate([
            'is_helpful'  => ['required', 'boolean'],
            'review_text' => ['nullable', 'string', 'max:500'],      // M3: 500 ký tự (đếm theo ký tự, tiếng Việt đúng)
        ]);
        try {
            $svc->rate($r->user(), $document->id, (bool) $data['is_helpful'], $data['review_text'] ?? null);
        } catch (RatingException $e) {
            return back()->withErrors($e->getMessage());
        }
        return redirect()->to(route('documents.show', $document) . '#reviews')->with('status', 'Đã lưu đánh giá của bạn.');
    }

    /** M4: người dùng xóa đánh giá của chính mình (sau đó đánh giá lại được) */
    public function destroy(Request $r, Document $document, RatingService $svc)
    {
        $rating = DocumentRating::where('document_id', $document->id)->where('user_id', $r->user()->id)->firstOrFail();
        $svc->delete($r->user(), $rating->id);
        return redirect()->to(route('documents.show', $document) . '#reviews')->with('status', 'Đã xóa đánh giá.');
    }
}
