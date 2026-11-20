<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Career;
use App\Services\Careers\Vacancies;
use Illuminate\Http\Request;

class CareerController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:120', 'status' => 'nullable|in:open,closed']);

        return view('admin.careers.index', ['career' => Career::withCount('applications')->when($r->filled('q'), fn ($q) => $q->where('career_title', 'like', '%'.$r->input('q').'%'))->when($r->filled('status'), fn ($q) => $q->where('status', $r->input('status')))->latest('id')->paginate(20)->withQueryString()]);
    }

    public function show(Career $career)
    {
        return view('admin.careers.show', ['career' => $career->loadCount('applications')]);
    }

    public function create()
    {
        return view('admin.careers.create');
    }

    public function edit(Career $career)
    {
        return view('admin.careers.edit', compact('career'));
    }

    private function rules(bool $update = false): array
    {
        return ['career_title' => 'required|string|max:255', 'career_description' => 'nullable|string|max:200000', 'work_type' => 'nullable|string|max:100', 'employment_type' => 'nullable|string|max:100', 'status' => 'required|in:open,closed'] + ($update ? ['_version' => 'required|string|size:64'] : []);
    }

    public function store(Request $r)
    {
        app(Vacancies::class)->save($r->user(), (string) $r->session()->get('auth_version'), null, $r->validate($this->rules()));

        return redirect()->route('careers.index')->with('success', 'Vacancy created.');
    }

    public function update(Request $r, Career $career)
    {
        $data = $r->validate($this->rules(true));
        app(Vacancies::class)->save($r->user(), (string) $r->session()->get('auth_version'), $career->id, $data, $data['_version']);

        return redirect()->route('careers.index')->with('success', 'Vacancy saved; existing URL retained.');
    }

    public function destroy(Request $r, Career $career)
    {
        $d = $r->validate(['_version' => 'required|string|size:64']);
        app(Vacancies::class)->delete($r->user(), (string) $r->session()->get('auth_version'), $career->id, $d['_version']);

        return redirect()->route('careers.index')->with('success', 'Empty vacancy deleted.');
    }
}
