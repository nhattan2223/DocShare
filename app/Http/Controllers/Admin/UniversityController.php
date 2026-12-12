<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\CleansInput;
use App\Http\Controllers\Controller;
use App\Models\University;
use App\Services\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UniversityController extends Controller
{
    use CleansInput;

    public function __construct(private AuditService $audit) {}

    public function index(Request $r)
    {
        $items = University::withCount('courses')
            ->when($r->q, fn ($x, $v) => $x->where(fn ($w) => $w
                ->where('name', 'like', $this->like($v))->orWhere('short_name', 'like', $this->like($v))))
            ->when($r->status, fn ($x, $v) => $x->where('status', $v))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.universities.index', compact('items'));
    }

    public function create() { return view('admin.universities.form', ['item' => null]); }

    public function edit(University $university) { return view('admin.universities.form', ['item' => $university]); }

    public function store(Request $r)
    {
        $this->clean($r, ['name', 'short_name']);
        $data = $r->validate([
            'name'       => ['required', 'string', 'max:191', 'unique:universities,name'],
            'short_name' => ['nullable', 'string', 'max:30', 'unique:universities,short_name'],
        ]);
        University::create($data);                       // status mặc định active (I1: form không có status)
        return redirect()->route('admin.universities.index')->with('status', 'Đã thêm trường.');
    }

    public function update(Request $r, University $university)
    {
        $this->clean($r, ['name', 'short_name']);
        $data = $r->validate([
            'name'       => ['required', 'string', 'max:191', "unique:universities,name,{$university->id}"],
            'short_name' => ['nullable', 'string', 'max:30', "unique:universities,short_name,{$university->id}"],
        ]);
        $university->update($data);
        return redirect()->route('admin.universities.index')->with('status', 'Đã cập nhật trường.');
    }

    /** Chỉ Admin đổi trạng thái (F2), luôn ghi audit_logs (H3) */
    public function toggleStatus(University $university)
    {
        DB::transaction(function () use ($university) {
            $u = University::whereKey($university->id)->lockForUpdate()->firstOrFail();
            $new = $u->status === 'active' ? 'inactive' : 'active';
            $u->update(['status' => $new]);
            $this->audit->log($new === 'active' ? 'university.activate' : 'university.deactivate', 'university', $u->id);
        });
        return back()->with('status', 'Đã đổi trạng thái trường.');
    }

    public function destroy(University $university)
    {
        if ($university->courses()->exists() || $university->documents()->exists() || $university->users()->exists()) {
            return back()->withErrors('Trường đang có dữ liệu liên quan, không thể xóa. Hãy chuyển sang "Ngừng hoạt động".');
        }
        try {
            DB::transaction(function () use ($university) {
                $this->audit->log('university.delete', 'university', $university->id, $university->only('name', 'short_name'));
                $university->delete();
            });
        } catch (QueryException $e) {                    // chốt chặn cuối: khóa ngoại restrictOnDelete
            return back()->withErrors('Không thể xóa do còn dữ liệu liên quan.');
        }
        return redirect()->route('admin.universities.index')->with('status', 'Đã xóa trường.');
    }
}
