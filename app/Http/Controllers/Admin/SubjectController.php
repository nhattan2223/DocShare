<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\CleansInput;
use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Services\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubjectController extends Controller
{
    use CleansInput;

    public function __construct(private AuditService $audit) {}

    public function index(Request $r)
    {
        $items = Subject::withCount('courses')
            ->when($r->q, fn ($x, $v) => $x->where('name', 'like', $this->like($v)))
            ->orderBy('name')->paginate(15)->withQueryString();
        return view('admin.subjects.index', compact('items'));
    }

    public function create() { return view('admin.subjects.form', ['item' => null]); }

    public function edit(Subject $subject) { return view('admin.subjects.form', ['item' => $subject]); }

    public function store(Request $r)
    {
        $this->clean($r, ['name']);
        Subject::create($r->validate(['name' => ['required', 'string', 'max:150', 'unique:subjects,name']]));
        return redirect()->route('admin.subjects.index')->with('status', 'Đã thêm môn học chung.');
    }

    public function update(Request $r, Subject $subject)
    {
        $this->clean($r, ['name']);
        $subject->update($r->validate(['name' => ['required', 'string', 'max:150', "unique:subjects,name,{$subject->id}"]]));
        return redirect()->route('admin.subjects.index')->with('status', 'Đã cập nhật môn học chung.');
    }

    public function destroy(Subject $subject)
    {
        if ($subject->courses()->exists()) {
            return back()->withErrors('Môn học chung đang có học phần, không thể xóa.');   // C5
        }
        try {
            DB::transaction(function () use ($subject) {
                $this->audit->log('subject.delete', 'subject', $subject->id, $subject->only('name'));
                $subject->delete();
            });
        } catch (QueryException $e) {
            return back()->withErrors('Không thể xóa do còn học phần liên quan.');
        }
        return redirect()->route('admin.subjects.index')->with('status', 'Đã xóa môn học chung.');
    }
}
