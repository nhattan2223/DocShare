<?php

namespace App\Http\Controllers;

use App\Exceptions\{InsufficientCreditException, UnlockException};
use App\Models\Document;
use App\Models\Unlock;
use App\Services\UnlockService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class UnlockController extends Controller
{
    public function index(Request $request)
    {
        $unlocks = Unlock::with(['document.course:id,name', 'document.firstPreview'])->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20);

        return view('documents.unlocked', compact('unlocks'));
    }

    public function store(Request $r, Document $document, UnlockService $svc)
    {
        try {
            $svc->unlock($r->user(), $document->id);
        } catch (InsufficientCreditException) {
            return back()->withErrors('Bạn không đủ điểm để mở khóa tài liệu này.');
        } catch (UnlockException $e) {
            return back()->withErrors($e->getMessage());
        } catch (QueryException $e) {
            if ((string) $e->getCode() !== '23000') throw $e;
            return back()->withErrors('Bạn đã mở khóa tài liệu này.');
        }
        return redirect()->route('documents.show', $document)->with('status', 'Đã mở khóa. Bạn có thể tải tài liệu và đánh giá.');
    }
}
