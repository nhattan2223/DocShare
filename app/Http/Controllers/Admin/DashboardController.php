<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Course, Subject, University, User};

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', [
            'universities' => University::count(),
            'subjects'     => Subject::count(),
            'courses'      => Course::count(),
            'users'        => User::where('role', 'user')->count(),
        ]);
    }
}
