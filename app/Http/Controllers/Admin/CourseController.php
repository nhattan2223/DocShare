<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\CleansInput;
use App\Http\Controllers\Controller;
use App\Models\{Course, Subject, University};
use App\Services\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CourseController extends Controller
{
    use CleansInput;

    public function __construct(private AuditService $audit) {}

    public function index(Request $r)
    {
        $items = Course::with(['university:id,name,short_name', 'subject:id,name'])
            ->when($r->university_id, fn ($x, $v) => $x->where('university_id', $v))
            ->when($r->subject_id, fn ($x, $v) => $x->where('subject_id', $v))
            ->when($r->status, fn ($x, $v) => $x->where('status', $v))
            ->when($r->q, fn ($x, $v) => $x->where(fn ($w) => $w
                ->where('name', 'like', $this->like($v))->orWhere('code', 'like', $this->like($v))))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.courses.index', [
            'items' => $items,
            'universities' => University::orderBy('name')->get(['id', 'name', 'short_name']),
            'subjects' => Subject::orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function formData(?Course $item): array
    {
        return [
            'item' => $item,
            // Z2: chỉ liệt kê trường active (khi sửa, vẫn giữ trường hiện tại của học phần)
            'universities' => University::where(function ($q) use ($item) {
                    $q->where('status', 'active');
                    if ($item) $q->orWhere('id', $item->university_id);
                })->orderBy('name')->get(['id', 'name', 'short_name', 'status']),
            'subjects' => Subject::orderBy('name')->get(['id', 'name']),
        ];
    }

    public function create() { return view('admin.courses.form', $this->formData(null)); }

    public function edit(Course $course) { return view('admin.courses.form', $this->formData($course)); }

    private function rules(Request $r, ?Course $course = null): array
    {
        return [
            'university_id' => ['required', Rule::exists('universities', 'id')->where(
                fn ($q) => $q->where('status', 'active')->when($course, fn ($w) => $w->orWhere('id', $course->university_id))
            )],
            'subject_id'    => ['required', 'exists:subjects,id'],
            'code'          => ['nullable', 'string', 'max:30'],
            'name'          => ['required', 'string', 'max:191',
                Rule::unique('courses')->where('university_id', $r->university_id)->ignore($course?->id)],
        ];
    }

    public function store(Request $r)
    {
        $this->clean($r, ['name', 'code']);
        Course::create($r->validate($this->rules($r)));          // status mặc định active
        return redirect()->route('admin.courses.index')->with('status', 'Đã thêm học phần.');
    }

    public function update(Request $r, Course $course)
    {
        $this->clean($r, ['name', 'code']);
        $data = $r->validate($this->rules($r, $course));

        DB::transaction(function () use ($data, $course) {
            $c = Course::whereKey($course->id)->lockForUpdate()->firstOrFail();

            // H1(a): học phần đã có tài liệu thì không được đổi trường
            if ((int) $data['university_id'] !== $c->university_id && $c->documents()->exists()) {
                throw ValidationException::withMessages(['university_id' => 'Học phần đã có tài liệu, không thể đổi trường.']);
            }
            $c->update($data);                                   // đổi môn chung (subject_id) luôn được
        });
        return redirect()->route('admin.courses.index')->with('status', 'Đã cập nhật học phần.');
    }

    public function toggleStatus(Course $course)
    {
        DB::transaction(function () use ($course) {
            $c = Course::whereKey($course->id)->lockForUpdate()->firstOrFail();
            $new = $c->status === 'active' ? 'inactive' : 'active';
            $c->update(['status' => $new]);
            $this->audit->log($new === 'active' ? 'course.activate' : 'course.deactivate', 'course', $c->id);
        });
        return back()->with('status', 'Đã đổi trạng thái học phần.');
    }

    public function destroy(Course $course)
    {
        if ($course->documents()->exists()) {
            return back()->withErrors('Học phần đang có tài liệu, không thể xóa. Hãy chuyển sang "Ngừng hoạt động".');
        }
        try {
            DB::transaction(function () use ($course) {
                $this->audit->log('course.delete', 'course', $course->id, $course->only('name', 'university_id'));
                $course->delete();
            });
        } catch (QueryException $e) {
            return back()->withErrors('Không thể xóa do còn dữ liệu liên quan.');
        }
        return redirect()->route('admin.courses.index')->with('status', 'Đã xóa học phần.');
    }
}
