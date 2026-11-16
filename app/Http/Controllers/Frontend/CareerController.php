<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Career;

class CareerController extends Controller
{
    /**
     * Display a listing of open positions.
     */
    public function index()
    {
        $jobs = Career::where('status', Career::STATUS_OPEN)
            ->latest()
            ->paginate(6);

        return view('frontend.careers.index', compact('jobs'));
    }

    /**
     * Display a specific career using slug.
     */
    public function show($slug)
    {
        // Get selected career
        $career = Career::where('slug', $slug)->firstOrFail();

        // Get other open positions
        $openPosition = Career::where('status', Career::STATUS_OPEN)
            ->where('id', '!=', $career->id)
            ->latest()
            ->take(5)
            ->get();

        return view('frontend.careers.show', compact('career', 'openPosition'));
    }
}
