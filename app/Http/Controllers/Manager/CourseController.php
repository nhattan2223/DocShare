<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Concerns\CleansInput;
use App\Http\Controllers\Controller;
use App\Models\{Course, Subject};
use App\Services\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    use CleansInput;

    public function __construct(private AuditService $audit) {}

    /** university_id luôn lấy từ tài khoản, KHÔNG nhận từ request */
    private function uid(): int
    {
        $id = auth()->user()->university_id;
        abort_if($id === null, 403, 'Tài khoản chưa được gán trường.');
        return $id;
    }

    /** Học phần của trường khác trả 404 */
    private function own(int $id): Course
    {
        return Course::where('university_id', $this->uid())->findOrFail($id);
    }

    public function index(Request $r)
    {
        $items = Course::with('subject:id,name')->where('university_id', $this->uid())
            ->when($r->subject_id, fn ($q, $v) => $q->where('subject_id', $v))
            ->when($r->status, fn ($q, $v) => $q->where('status', $v))
            ->when($r->q, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('name', 'like', $this->like($v))->orWhere('code', 'like', $this->like($v))))
            ->orderBy('name')->paginate(15)->withQueryString();
        return view('manager.courses.index', ['items' => $items, 'subjects' => Subject::orderBy('name')->get(['id', 'name'])]);
    }

    public function create()
    {
        return view('manager.courses.form', ['item' => null, 'subjects' => Subject::orderBy('name')->get(['id', 'name'])]);
    }

    public function edit(int $course)
    {
        return view('manager.courses.form', ['item' => $this->own($course), 'subjects' => Subject::orderBy('name')->get(['id', 'name'])]);
    }

    private function rules(?Course $course = null): array
    {
        return [
            'subject_id' => ['required', 'exists:subjects,id'],          // gán mỗi học phần vào một môn chung
            'code'       => ['nullable', 'string', 'max:30'],
            'name'       => ['required', 'string', 'max:191',
                Rule::unique('courses')->where('university_id', $this->uid())->ignore($course?->id)],
        ];
    }

    public function store(Request $r)
    {
        $this->clean($r, ['name', 'code']);
        $data = $r->validate($this->rules());
        Course::create($data + ['university_id' => $this->uid()]);       // status mặc định active
        return redirect()->route('manager.courses.index')->with('status', 'Đã thêm học phần.');
    }

    public function update(Request $r, int $course)
    {
        $c = $this->own($course);
        $this->clean($r, ['name', 'code']);
        $c->update($r->validate($this->rules($c)));                      // không đổi trường (university_id)
        return redirect()->route('manager.courses.index')->with('status', 'Đã cập nhật học phần.');
    }

    /** P6: Manager được ngừng hoạt động / kích hoạt lại học phần của trường mình */
    public function toggleStatus(int $course)
    {
        $this->own($course);
        DB::transaction(function () use ($course) {
            $c = Course::whereKey($course)->lockForUpdate()->firstOrFail();
            $new = $c->status === 'active' ? 'inactive' : 'active';
            $c->update(['status' => $new]);
            $this->audit->log($new === 'active' ? 'course.activate' : 'course.deactivate', 'course', $c->id);
        });
        return back()->with('status', 'Đã đổi trạng thái học phần.');
    }

    public function destroy(int $course)
    {
        $c = $this->own($course);
        if ($c->documents()->exists()) {
            return back()->withErrors('Học phần đang có tài liệu, không thể xóa. Hãy chuyển sang "Ngừng hoạt động".');
        }
        try {
            DB::transaction(function () use ($c) {
                $this->audit->log('course.delete', 'course', $c->id, $c->only('name', 'university_id'));
                $c->delete();
            });
        } catch (QueryException $e) {
            return back()->withErrors('Không thể xóa do còn dữ liệu liên quan.');
        }
        return redirect()->route('manager.courses.index')->with('status', 'Đã xóa học phần.');
    }
}
