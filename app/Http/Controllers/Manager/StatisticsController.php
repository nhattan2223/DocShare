<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Services\StatisticsService;
use Illuminate\Http\Request;

class StatisticsController extends Controller
{
    /** university_id lấy từ tài khoản, không có tham số nào để xem trường khác */
    private function uid(Request $r): int
    {
        $id = $r->user()->university_id;
        abort_if($id === null, 403, 'Tài khoản chưa được gán trường.');
        return $id;
    }

    public function index(Request $r, StatisticsService $svc)
    {
        return view('staff.statistics', $svc->manager($this->uid($r)) + ['title' => 'Thống kê của trường', 'refreshRoute' => route('manager.statistics.refresh')]);
    }

    public function refresh(Request $r, StatisticsService $svc)
    {
        $svc->forgetManager($this->uid($r));
        return redirect()->route('manager.statistics')->with('status', 'Đã làm mới số liệu.');
    }
}
