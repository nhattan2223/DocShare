<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StatisticsService;

class StatisticsController extends Controller
{
    public function index(StatisticsService $svc)
    {
        return view('staff.statistics', $svc->admin() + ['title' => 'Thống kê hệ thống', 'refreshRoute' => route('admin.statistics.refresh')]);
    }

    public function refresh(StatisticsService $svc)
    {
        $svc->forgetAdmin();
        return redirect()->route('admin.statistics')->with('status', 'Đã làm mới số liệu.');
    }
}
