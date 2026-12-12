<?php

namespace App\Http\Controllers;

use App\Exceptions\{DocumentException, RequestException};
use App\Models\{DocumentRequest, RequestOffer};
use App\Services\RequestOfferService;
use Illuminate\Http\Request;

class RequestOfferController extends Controller
{
    public function store(Request $r, DocumentRequest $documentRequest, RequestOfferService $svc)
    {
        $r->merge(['note' => ($n = trim((string) $r->input('note'))) === '' ? null : $n]);
        $data = $r->validate(['file' => ['required', 'file', 'max:20480'], 'note' => ['nullable', 'string', 'max:500']]);
        try {
            $svc->submit($r->user(), $documentRequest->id, $r->file('file'), $data['note'] ?? null);
        } catch (RequestException|DocumentException $e) {
            return back()->withErrors($e->getMessage());
        }
        return back()->with('status', 'Đã gửi file. Chỉ người đăng yêu cầu xem được file này.');
    }

    public function download(Request $r, RequestOffer $offer, RequestOfferService $svc)
    {
        try {
            return redirect()->away($svc->downloadUrl($r->user(), $offer));
        } catch (RequestException $e) {
            return back()->withErrors($e->getMessage());
        }
    }

    public function accept(Request $r, RequestOffer $offer, RequestOfferService $svc)
    {
        try { $svc->accept($r->user(), $offer->id); }
        catch (RequestException $e) { return back()->withErrors($e->getMessage()); }
        return back()->with('status', 'Đã chấp nhận file. Người gửi đã nhận điểm thưởng.');
    }

    public function reject(Request $r, RequestOffer $offer, RequestOfferService $svc)
    {
        $data = $r->validate(['reason' => ['nullable', 'string', 'max:500']]);               // S5: lý do tùy chọn
        try { $svc->reject($r->user(), $offer->id, ($data['reason'] ?? null) ?: null); }
        catch (RequestException $e) { return back()->withErrors($e->getMessage()); }
        return back()->with('status', 'Đã từ chối file.');
    }

    public function destroy(Request $r, RequestOffer $offer, RequestOfferService $svc)
    {
        try { $svc->deleteOwn($r->user(), $offer->id); }
        catch (RequestException $e) { return back()->withErrors($e->getMessage()); }
        return back()->with('status', 'Đã xóa file.');
    }
}
