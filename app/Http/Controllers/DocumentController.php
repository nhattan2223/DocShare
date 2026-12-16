<?php

namespace App\Http\Controllers;

use App\Exceptions\DocumentException;
use App\Http\Controllers\Concerns\CleansInput;
use App\Models\{Course, Document, University};
use App\Jobs\GeneratePreviewJob;
use App\Services\{DocumentManageService, DocumentUploadService, StorageService};
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    use CleansInput;

    public function create()
    {
        return view('documents.create', ['universities' => University::active()->orderBy('name')->get(['id', 'name', 'short_name'])]);
    }

    public function store(Request $r, DocumentUploadService $svc)
    {
        $this->clean($r, ['title', 'university_name', 'course_name', 'custom_university_name', 'custom_course_name']);
        $targetRules = $r->hasAny(['university_name', 'course_name']) ? [
            'university_name' => ['required', 'string', 'max:191'],
            'course_name'     => ['required', 'string', 'max:191'],
        ] : [
            'mode'                   => ['required', 'in:existing,new_course,new_university'],
            'university_id'          => ['required_if:mode,existing,new_course', 'nullable', 'integer'],
            'course_id'              => ['required_if:mode,existing', 'nullable', 'integer'],
            'custom_university_name' => ['required_if:mode,new_university', 'nullable', 'string', 'max:191'],
            'custom_course_name'     => ['required_if:mode,new_course,new_university', 'nullable', 'string', 'max:191'],
        ];
        $data = $r->validate($targetRules + [
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'file'        => ['required', 'file', 'max:20480'],
        ]);

        try {
            $doc = $svc->create($r->user(), $data, $r->file('file'));
        } catch (DocumentException $e) {
            return back()->withInput($r->except('file'))->withErrors($e->getMessage());
        }

        return redirect()->route('documents.mine')->with('status', $doc->status === 'approved'
            ? 'Đăng tài liệu thành công, bạn nhận +' . config('points.doc_approved') . ' điểm.'
            : 'Đã gửi tài liệu, đang chờ duyệt (tài liệu sẽ bị ẩn cho tới khi được duyệt).');
    }

    /** Tài liệu đã tải lên: mọi trạng thái của chính mình */
    public function mine(Request $r)
    {
        $items = Document::with(['university:id,name,short_name', 'course:id,name', 'firstPreview'])
            ->where('user_id', $r->user()->id)->latest('id')->paginate(15);
        return view('documents.mine', compact('items'));
    }

    public function download(Document $document, StorageService $storage)
    {
        $this->authorize('download', $document);
        $url = $storage->signedUrl(config('supabase.bucket_private'), $document->file_path, 60, $document->original_name);
        return redirect()->away($url);
    }

    /** Học phần chọn được khi đăng (học phần active và trường active) */
    public function courseOptions(University $university)
    {
        if ($university->status !== 'active') return response()->json([]);
        return response()->json(
            Course::selectable()->where('university_id', $university->id)->orderBy('name')->get(['id', 'name', 'code'])
        );
    }

    /** AA2: sửa tiêu đề và mô tả */
    public function edit(Document $document)
    {
        $this->authorize('update', $document);
        return view('documents.edit', ['doc' => $document]);
    }

    public function update(Request $r, Document $document)
    {
        $this->authorize('update', $document);
        $this->clean($r, ['title']);
        $document->update($r->validate([
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]));
        return redirect()->route('documents.mine')->with('status', 'Đã cập nhật tài liệu.');
    }

    /** AA1: tác giả xóa tài liệu pending/rejected chưa có người mở khóa */
    public function destroy(Request $r, Document $document, DocumentManageService $svc)
    {
        $this->authorize('delete', $document);
        try {
            $svc->delete($r->user(), $document->id);
        } catch (DocumentException $e) {
            return back()->withErrors($e->getMessage());
        }
        return redirect()->route('documents.mine')->with('status', 'Đã xóa tài liệu.');
    }

    /** K3: nút "Tạo lại bản xem trước" */
    public function regeneratePreview(Document $document)
    {
        $this->authorize('regeneratePreview', $document);
        $document->forceFill(['preview_status' => 'pending'])->saveQuietly();
        GeneratePreviewJob::dispatch($document->id);
        return back()->with('status', 'Đang tạo lại bản xem trước.');
    }
}
