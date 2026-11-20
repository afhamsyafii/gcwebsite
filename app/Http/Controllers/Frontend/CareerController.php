<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Career;
use Illuminate\Http\Request;

class CareerController extends Controller
{
    public function index(Request $r)
    {
        $f = $r->validate(['q' => 'nullable|string|max:120', 'employment_type' => 'nullable|string|max:100', 'work_type' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1|max:100000']);
        $q = Career::open();
        if ($r->filled('q')) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $f['q']).'%';
            $q->where(fn ($q) => $q->whereRaw("career_title LIKE ? ESCAPE '!'", [$term])->orWhereRaw("career_description LIKE ? ESCAPE '!'", [$term]));
        }
        foreach (['employment_type', 'work_type'] as $key) {
            if ($r->filled($key)) {
                $q->where($key, $f[$key]);
            }
        }
        $jobs = $q->latest('id')->paginate(9)->withQueryString();
        $employmentTypes = Career::open()->whereNotNull('employment_type')->distinct()->orderBy('employment_type')->pluck('employment_type');
        $workTypes = Career::open()->whereNotNull('work_type')->distinct()->orderBy('work_type')->pluck('work_type');

        return view('frontend.careers.index', compact('jobs', 'employmentTypes', 'workTypes'));
    }

    public function show(string $slug)
    {
        $career = Career::open()->where('slug', $slug)->firstOrFail();
        $openPosition = Career::open()->whereKeyNot($career->id)->latest('id')->limit(3)->get();

        return view('frontend.careers.show', compact('career', 'openPosition'));
    }
}
