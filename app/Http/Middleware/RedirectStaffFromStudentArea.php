<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Q4: Admin/Manager bị chuyển hẳn về trang quản lý khi vào khu vực của sinh viên */
class RedirectStaffFromStudentArea
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && $u->role !== 'user') return redirect($u->homeUrl());
        return $next($request);
    }
}
