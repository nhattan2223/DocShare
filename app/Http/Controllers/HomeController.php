<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\RecommendationService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $r, RecommendationService $recs)
    {
        return view('home', [
            'recommended' => $recs->forUser($r->user()),
            'latest' => Document::approved()->with(['course:id,name', 'university:id,name,short_name', 'firstPreview'])
                ->orderByDesc('approved_at')->orderByDesc('id')->limit(8)->get(),
        ]);
    }
}
