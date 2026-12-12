<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\CleansInput;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    use CleansInput;

    public function __construct(private AuditService $audit) {}

    public function index(Request $r)
    {
        $this->clean($r, ['q']);
        $items = User::with('university:id,name,short_name')
            ->when($r->q, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('name', 'like', $this->like($v))->orWhere('email', 'like', $this->like($v))))
            ->when($r->role, fn ($q, $v) => $q->where('role', $v))
            ->when($r->status, fn ($q, $v) => $q->where('status', $v))
            ->latest('id')->paginate(20)->withQueryString();
        return view('admin.users.index', compact('items'));
    }

    public function createManager()
    {
        // P4: chỉ gán Manager cho trường đang hoạt động
        return view('admin.users.create-manager', [
            'universities' => \App\Models\University::active()->orderBy('name')->get(['id', 'name', 'short_name']),
        ]);
    }

    public function storeManager(Request $r)
    {
        $r->merge(['email' => mb_strtolower(trim((string) $r->input('email')))]);
        $this->clean($r, ['name']);
        $data = $r->validate([
            'name'          => ['required', 'string', 'max:100'],
            'email'         => ['required', 'email:rfc', 'max:191', 'unique:users,email'],   // một email chỉ một tài khoản (C1)
            'university_id' => ['required', Rule::exists('universities', 'id')->where('status', 'active')],
            'password'      => ['required', 'string', Password::min(8)],
        ]);

        try {
            DB::transaction(function () use ($data) {
                // Q2: coi như đã xác minh email, không +20 điểm đăng ký, không bắt đổi mật khẩu
                $m = User::create([
                    'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'],   // cast 'hashed' tự băm
                    'role' => 'manager', 'university_id' => $data['university_id'],
                    'balance' => 0, 'status' => 'active', 'email_verified_at' => now(),
                ]);
                $this->audit->log('user.create_manager', 'user', $m->id, ['university_id' => $m->university_id]);
            });
        } catch (QueryException $e) {
            if ((string) $e->getCode() !== '23000') throw $e;
            return back()->withInput($r->except('password'))->withErrors('Email đã được sử dụng.');
        }
        return redirect()->route('admin.users.index')->with('status', 'Đã tạo tài khoản Manager.');
    }

    /** Q3: Admin khóa/mở khóa mọi tài khoản, trừ chính mình */
    public function toggleStatus(Request $r, User $user)
    {
        if ($user->id === $r->user()->id) return back()->withErrors('Bạn không thể tự khóa tài khoản của mình.');

        DB::transaction(function () use ($user) {
            $u = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $new = $u->status === 'active' ? 'locked' : 'active';
            $u->update(['status' => $new]);
            $this->audit->log($new === 'locked' ? 'user.lock' : 'user.unlock', 'user', $u->id);

            if ($new === 'locked') {                                  // đăng xuất ngay mọi phiên đang mở
                try { DB::table('sessions')->where('user_id', $u->id)->delete(); } catch (\Throwable) {}
            }
        });
        return back()->with('status', 'Đã đổi trạng thái tài khoản.');
    }
}
