<?php

namespace App\Http\Controllers;

use App\Exceptions\RequestException;
use App\Http\Controllers\Concerns\CleansInput;
use App\Models\DocumentRequest;
use App\Services\DocumentRequestService;
use Illuminate\Http\Request;

class DocumentRequestController extends Controller
{
    use CleansInput;

    /** Danh sách chung: chỉ yêu cầu đang mở và chưa quá hạn (S7) */
    public function index(Request $r)
    {
        $this->clean($r, ['q']);
        $items = DocumentRequest::with('user:id,name')->where('status', 'open')->where('expires_at', '>', now())
            ->when($r->q, fn ($q, $v) => $q->where('title', 'like', $this->like($v)))
            ->latest('id')->paginate(12)->withQueryString();
        return view('requests.index', compact('items'));
    }

    public function mine(Request $r)
    {
        $items = DocumentRequest::where('user_id', $r->user()->id)
            ->withCount(['offers as pending_count' => fn ($q) => $q->where('status', 'pending')])
            ->latest('id')->paginate(15);
        return view('requests.mine', compact('items'));
    }

    public function create() { return view('requests.create'); }

    public function store(Request $r, DocumentRequestService $svc)
    {
        $this->clean($r, ['title']);
        $min = config('docshare.request_min_hours'); $max = config('docshare.request_max_days');
        $data = $r->validate([
            'title'         => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:2000'],
            'reward_points' => ['required', 'integer', 'between:1,10'],
            'expires_at'    => ['required', 'date', function ($attr, $v, $fail) use ($min, $max) {
                try { $t = \Carbon\Carbon::parse($v); } catch (\Throwable) { return $fail('Thời hạn không hợp lệ.'); }
                if ($t->lt(now()->addHours($min))) $fail("Thời hạn phải sau hiện tại ít nhất {$min} giờ.");
                if ($t->gt(now()->addDays($max)))  $fail("Thời hạn tối đa {$max} ngày.");
            }],
        ]);
        try {
            $req = $svc->create($r->user(), $data);
        } catch (RequestException $e) {
            return back()->withInput()->withErrors($e->getMessage());
        }
        return redirect()->route('requests.show', $req)->with('status', 'Đã tạo yêu cầu tài liệu.');
    }

    public function show(Request $r, DocumentRequest $documentRequest)
    {
        $user = $r->user();
        $isOwner = $documentRequest->user_id === $user->id;
        // Người khác chỉ thấy yêu cầu đang mở; cancelled/expired nhận 404 (S7)
        abort_unless($isOwner || $documentRequest->isOpenNow(), 404);

        $documentRequest->load('user:id,name');
        $offers = $isOwner
            ? $documentRequest->offers()->with('user:id,name')->orderBy('created_at')->get()
            : $documentRequest->offers()->where('user_id', $user->id)->orderBy('created_at')->get();   // file của người khác không hiển thị

        return view('requests.show', [
            'req' => $documentRequest, 'isOwner' => $isOwner, 'offers' => $offers,
            'openNow' => $documentRequest->isOpenNow(),
            'remaining' => max(0, config('docshare.max_offers_per_request') - ($isOwner ? 0 : $offers->count())),
        ]);
    }

    public function cancel(Request $r, DocumentRequest $documentRequest, DocumentRequestService $svc)
    {
        try {
            $svc->cancel($r->user(), $documentRequest->id);
        } catch (RequestException $e) {
            return back()->withErrors($e->getMessage());
        }
        return redirect()->route('requests.mine')->with('status', 'Đã hủy yêu cầu.');
    }
}
