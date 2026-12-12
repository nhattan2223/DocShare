<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ReviewException;
use App\Http\Controllers\Concerns\{BuildsStaffDocumentView, CleansInput};
use App\Http\Controllers\Controller;
use App\Models\{Document, DocumentRating, PendingDocument, University};
use App\Services\{DocumentReviewService, RatingService, StorageService};
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    use BuildsStaffDocumentView, CleansInput;

    /** P1: danh sách mọi tài liệu, lọc theo trạng thái, trường, từ khóa */
    public function index(Request $r)
    {
        $this->clean($r, ['q']);
        $items = Document::with(['author:id,name', 'university:id,name,short_name', 'course:id,name'])
            ->when($r->status, fn ($q, $v) => $q->where('status', $v))
            ->when($r->integer('university_id'), fn ($q, $v) => $q->where('university_id', $v))
            ->when($r->q, fn ($q, $v) => $q->where('title', 'like', $this->like($v)))
            ->latest('id')->paginate(20)->withQueryString();
        return view('admin.documents.index', [
            'items' => $items, 'universities' => University::orderBy('name')->get(['id', 'name', 'short_name']),
        ]);
    }

    /** Hàng chờ duyệt: mọi tài liệu pending, lọc theo reviewer_role (O1) */
    public function pending(Request $r)
    {
        $items = PendingDocument::with(['author:id,name', 'university:id,name,short_name,status'])
            ->when(in_array($r->role, ['admin', 'manager'], true), fn ($q) => $q->where('reviewer_role', $r->role))
            ->orderBy('created_at')->paginate(20)->withQueryString();
        return view('staff.pending', ['items' => $items, 'prefix' => 'admin', 'isAdmin' => true]);
    }

    public function show(Document $document)
    {
        return view('staff.document', $this->detail($document, 'admin'));
    }

    public function download(Document $document, StorageService $storage)
    {
        $this->authorize('download', $document);
        return redirect()->away($storage->signedUrl(config('supabase.bucket_private'), $document->file_path, 60, $document->original_name));
    }

    public function edit(Document $document) { return view('admin.documents.edit', ['doc' => $document]); }

    public function update(Request $r, Document $document, DocumentReviewService $svc)
    {
        $this->clean($r, ['title']);
        $data = $r->validate(['title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:2000']]);
        $svc->adminUpdate($r->user(), $document, $data);
        return redirect()->route('admin.documents.show', $document)->with('status', 'Đã cập nhật tài liệu.');
    }

    public function approve(Request $r, Document $document, DocumentReviewService $svc)
    {
        $this->authorize('review', $document);
        $this->clean($r, ['university_name', 'short_name', 'course_name']);
        $data = $r->validate([
            'university_name' => ['nullable', 'string', 'max:191'], 'short_name' => ['nullable', 'string', 'max:30'],
            'course_name'     => ['required', 'string', 'max:191'], 'subject_id' => ['nullable', 'exists:subjects,id'],
        ]);
        try {
            $res = $svc->approve($r->user(), $document->id, $data);
        } catch (ReviewException $e) {
            return back()->withInput()->withErrors($e->getMessage());
        }
        $msg = 'Đã duyệt. ' . ($res['uniCreated'] ? "Đã tạo trường mới: {$res['uni']->name}. " : '')
             . ($res['merged'] ? "Đã gộp vào học phần có sẵn: {$res['course']->name}." : "Đã tạo học phần mới: {$res['course']->name}.");
        return redirect()->route('admin.documents.pending')->with('status', $msg);
    }

    public function reject(Request $r, Document $document, DocumentReviewService $svc)
    {
        $this->authorize('review', $document);
        $data = $r->validate(['reason' => ['required', 'string', 'max:500']]);
        $svc->reject($r->user(), $document->id, $data['reason']);
        return redirect()->route('admin.documents.pending')->with('status', 'Đã từ chối tài liệu.');
    }

    public function remove(Request $r, Document $document, DocumentReviewService $svc)
    {
        $data = $r->validate(['reason' => ['required', 'string', 'max:500']]);
        try { $svc->remove($r->user(), $document->id, $data['reason']); }
        catch (ReviewException $e) { return back()->withErrors($e->getMessage()); }
        return redirect()->route('admin.documents.show', $document)->with('status', 'Đã gỡ tài liệu.');
    }

    public function destroy(Request $r, Document $document, DocumentReviewService $svc)
    {
        try { $svc->destroy($r->user(), $document->id); }
        catch (ReviewException $e) { return back()->withErrors($e->getMessage()); }
        return redirect()->route('admin.documents.index')->with('status', 'Đã xóa tài liệu.');
    }

    /** Admin xóa nhận xét vi phạm (ghi audit_logs trong RatingService) */
    public function destroyRating(Request $r, DocumentRating $rating, RatingService $svc)
    {
        $svc->delete($r->user(), $rating->id);
        return back()->with('status', 'Đã xóa nhận xét.');
    }
}
