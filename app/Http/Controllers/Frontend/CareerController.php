<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Career;
use App\Models\CorporateProfile;
use App\Services\Careers\Presentation;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class CareerController extends Controller
{
    public function index(Request $request, Presentation $presentation)
    {
        $reference = $request->session()->get('career_reference');
        if (is_string($reference) && $reference !== '') {
            return view('frontend.careers.confirmation', compact('reference'));
        }
        $validation = validator($request->query(), ['q' => 'nullable|string|max:120', 'employment_type' => 'nullable|string|max:100', 'work_type' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1|max:100000']);
        abort_if(! $request->expectsJson() && $validation->fails(), 400, 'Invalid vacancy filter or page.');
        $values = $validation->validate();
        $filters = array_filter(Arr::only($values, ['q', 'employment_type', 'work_type']), fn ($value) => filled($value));

        $query = Career::open();
        if (isset($filters['q'])) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->where(fn ($q) => $q->whereRaw("career_title LIKE ? ESCAPE '!'", [$term])->orWhereRaw("career_description LIKE ? ESCAPE '!'", [$term]));
        }
        foreach (['employment_type', 'work_type'] as $key) {
            if (isset($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }
        $jobs = $query->latest('id')->paginate(9, page: (int) ($values['page'] ?? 1))->appends($filters)->fragment('open-positions');
        abort_if($jobs->currentPage() > $jobs->lastPage(), 404);
        $employmentTypes = Career::open()->whereRaw("TRIM(employment_type) <> ''")->distinct()->orderBy('employment_type')->pluck('employment_type');
        $workTypes = Career::open()->whereRaw("TRIM(work_type) <> ''")->distinct()->orderBy('work_type')->pluck('work_type');
        $profile = CorporateProfile::current();
        $hero = $presentation->image($profile, 'careers');
        $culture = $presentation->image($profile, 'team', $hero['url'] ?? null)
            ?? $presentation->image($profile, 'introduction', $hero['url'] ?? null);

        return view('frontend.careers.index', compact('jobs', 'employmentTypes', 'workTypes', 'filters', 'hero', 'culture'));
    }

    public function show(Request $request, string $slug, Presentation $presentation)
    {
        $career = Career::open()->where('slug', $slug)->firstOrFail();
        $openPosition = Career::open()->whereKeyNot($career->id)->latest('id')->limit(3)->get();
        $request->attributes->set(Career::class, $career);
        $description = $presentation->description($career);

        return view('frontend.careers.show', compact('career', 'openPosition', 'description'));
    }
}
