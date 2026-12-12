<?php

namespace App\Http\Controllers\Manager;

use App\Exceptions\ReviewException;
use App\Http\Controllers\Concerns\{BuildsStaffDocumentView, CleansInput};
use App\Http\Controllers\Controller;
use App\Models\{Document, PendingDocument};
use App\Services\{DocumentReviewService, StorageService};
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    use BuildsStaffDocumentView, CleansInput;

    /** Hàng chờ duyệt của TRƯỜNG MÌNH; university_id lấy từ tài khoản, không nhận từ request */
    public function pending(Request $r)
    {
        $items = PendingDocument::with(['author:id,name', 'university:id,name,short_name,status'])
            ->where('university_id', $r->user()->university_id)
            ->orderBy('created_at')->paginate(20);
        return view('staff.pending', ['items' => $items, 'prefix' => 'manager', 'isAdmin' => false]);
    }

    /** AE1: lịch sử các tài liệu đã duyệt, bị từ chối hoặc bị gỡ của trường mình */
    public function history(Request $r)
    {
        $items = Document::with(['author:id,name', 'course:id,name'])
            ->where('university_id', $r->user()->university_id)->where('status', '!=', 'pending')
            ->when(in_array($r->status, ['approved', 'rejected', 'removed'], true), fn ($q) => $q->where('status', $r->status))
            ->latest('id')->paginate(20)->withQueryString();
        return view('manager.history', compact('items'));
    }

    public function show(Document $document)
    {
        $this->authorize('manage', $document);
        return view('staff.document', $this->detail($document, 'manager'));
    }

    public function download(Document $document, StorageService $storage)
    {
        $this->authorize('manage', $document);
        $this->authorize('download', $document);
        return redirect()->away($storage->signedUrl(config('supabase.bucket_private'), $document->file_path, 60, $document->original_name));
    }

    public function approve(Request $r, Document $document, DocumentReviewService $svc)
    {
        $this->authorize('review', $document);
        $this->clean($r, ['course_name']);
        $data = $r->validate(['course_name' => ['required', 'string', 'max:191'], 'subject_id' => ['nullable', 'exists:subjects,id']]);
        try {
            $res = $svc->approve($r->user(), $document->id, $data);
        } catch (ReviewException $e) {
            return back()->withInput()->withErrors($e->getMessage());
        }
        $msg = $res['merged'] ? "Đã duyệt và gộp vào học phần có sẵn: {$res['course']->name}." : "Đã duyệt và tạo học phần mới: {$res['course']->name}.";
        return redirect()->route('manager.documents.pending')->with('status', $msg);
    }

    public function reject(Request $r, Document $document, DocumentReviewService $svc)
    {
        $this->authorize('review', $document);
        $data = $r->validate(['reason' => ['required', 'string', 'max:500']]);
        $svc->reject($r->user(), $document->id, $data['reason']);
        return redirect()->route('manager.documents.pending')->with('status', 'Đã từ chối tài liệu.');
    }
}
