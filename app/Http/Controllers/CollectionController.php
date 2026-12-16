<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\CleansInput;
use App\Models\{Collection, Document, User};
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CollectionController extends Controller
{
    use CleansInput;

    public function index(Request $r)
    {
        $items = Collection::where('user_id', $r->user()->id)->with('coverDocuments.firstPreview')
            ->withCount('documents')->latest('id')->get();
        return view('collections.index', compact('items'));
    }

    public function create() { return view('collections.form', ['item' => null]); }

    public function edit(Collection $collection)
    {
        $this->authorize('manage', $collection);
        return view('collections.form', ['item' => $collection]);
    }

    private function validated(Request $r): array
    {
        $this->clean($r, ['name', 'description']);
        return $r->validate([
            'name'        => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'visibility'  => ['required', 'in:private,public'],
        ]);
    }

    /** share_token NOT NULL, sinh ngay khi tạo (R1); trùng token thì sinh lại */
    private function createWithToken(array $attrs): Collection
    {
        for ($i = 0; $i < 5; $i++) {
            try {
                return Collection::create($attrs + ['share_token' => Str::random(32)]);
            } catch (QueryException $e) {
                if ((string) $e->getCode() !== '23000') throw $e;
            }
        }
        throw new \RuntimeException('Không sinh được share_token.');
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);
        $uid = $r->user()->id;

        $ok = DB::transaction(function () use ($data, $uid) {
            User::whereKey($uid)->lockForUpdate()->firstOrFail();               // hai request song song không vượt giới hạn
            if (Collection::where('user_id', $uid)->count() >= config('docshare.max_collections')) return false;
            $this->createWithToken($data + ['user_id' => $uid]);
            return true;
        });
        if (!$ok) return back()->withInput()->withErrors('Bạn đã đạt tối đa ' . config('docshare.max_collections') . ' bộ sưu tập.');
        return redirect()->route('collections.index')->with('status', 'Đã tạo bộ sưu tập.');
    }

    public function update(Request $r, Collection $collection)
    {
        $this->authorize('manage', $collection);
        $collection->update($this->validated($r));                              // token giữ nguyên khi đổi public/private (R1)
        return redirect()->route('collections.show', $collection)->with('status', 'Đã cập nhật bộ sưu tập.');
    }

    public function destroy(Collection $collection)
    {
        $this->authorize('manage', $collection);
        $collection->delete();                                                  // collection_documents xóa theo cascade
        return redirect()->route('collections.index')->with('status', 'Đã xóa bộ sưu tập.');
    }

    /** S1: tạo link mới, link cũ hết hiệu lực */
    public function regenerateToken(Collection $collection)
    {
        $this->authorize('manage', $collection);
        for ($i = 0; $i < 5; $i++) {
            try {
                $collection->update(['share_token' => Str::random(32)]);
                return back()->with('status', 'Đã tạo link mới. Link cũ không còn dùng được.');
            } catch (QueryException $e) {
                if ((string) $e->getCode() !== '23000') throw $e;
            }
        }
        return back()->withErrors('Không tạo được link mới, hãy thử lại.');
    }

    /** Chủ sở hữu xem bộ sưu tập của mình: thấy cả tài liệu đã bị gỡ để tự bớt đi (R3) */
    public function show(Collection $collection)
    {
        $this->authorize('manage', $collection);
        $docs = $collection->documents()->with(['course:id,name', 'firstPreview'])
            ->orderByPivot('created_at', 'desc')->orderByDesc('documents.id')->paginate(20);
        return view('collections.show', ['c' => $collection, 'docs' => $docs]);
    }

    /** R3: thêm được cả tài liệu chưa mở khóa (chỉ để đánh dấu), nhưng phải đang approved */
    public function addDocument(Collection $collection, Document $document)
    {
        $this->authorize('manage', $collection);
        if ($document->status !== 'approved') return back()->withErrors('Chỉ thêm được tài liệu đang hiển thị.');

        $res = DB::transaction(function () use ($collection, $document) {
            Collection::whereKey($collection->id)->lockForUpdate()->firstOrFail();
            if (DB::table('collection_documents')->where('collection_id', $collection->id)->where('document_id', $document->id)->exists())
                return 'exists';
            if (DB::table('collection_documents')->where('collection_id', $collection->id)->count() >= config('docshare.max_collection_docs'))
                return 'full';
            DB::table('collection_documents')->insertOrIgnore([
                'collection_id' => $collection->id, 'document_id' => $document->id, 'created_at' => now(),
            ]);
            return 'ok';
        });

        return match ($res) {
            'full'   => back()->withErrors('Bộ sưu tập đã đạt tối đa ' . config('docshare.max_collection_docs') . ' tài liệu.'),
            'exists' => back()->with('status', 'Tài liệu đã có trong bộ sưu tập này.'),
            default  => back()->with('status', "Đã thêm vào bộ sưu tập \"{$collection->name}\"."),
        };
    }

    public function removeDocument(Collection $collection, int $document)
    {
        $this->authorize('manage', $collection);
        DB::table('collection_documents')->where('collection_id', $collection->id)->where('document_id', $document)->delete();
        return back()->with('status', 'Đã bỏ tài liệu khỏi bộ sưu tập.');
    }
}
