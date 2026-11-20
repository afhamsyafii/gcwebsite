<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Career;
use App\Models\CareerApplication;
use App\Services\Careers\Applications;
use App\Services\Careers\ProcessingFailure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CareerApplicationController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['career' => 'nullable|string|max:255', 'career_id' => 'nullable|integer|min:1', 'status' => 'nullable|string|max:100', 'q' => 'nullable|string|max:120']);
        $q = CareerApplication::with(['career', 'receipt'])->when($r->filled('career_id'), fn ($q) => $q->where('career_id', $r->integer('career_id')))->when($r->filled('career'), fn ($q) => $q->whereHas('career', fn ($c) => $c->where('career_title', $r->input('career'))))->when($r->filled('status'), fn ($q) => $q->where('status', $r->input('status')));
        if ($r->filled('q')) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $r->input('q')).'%';
            $q->where(fn ($q) => $q->whereRaw("full_name LIKE ? ESCAPE '!'", [$term])->orWhereRaw("email LIKE ? ESCAPE '!'", [$term])->orWhereRaw("phone LIKE ? ESCAPE '!'", [$term]));
        }

        return view('admin.applications.index', ['applications' => $q->latest('id')->paginate(20)->withQueryString(), 'careers' => Career::orderBy('career_title')->get(), 'statuses' => CareerApplication::distinct()->orderBy('status')->pluck('status')]);
    }

    public function show($id)
    {
        return view('admin.applications.show', ['application' => CareerApplication::with(['career', 'receipt'])->findOrFail($id)]);
    }

    public function edit($id)
    {
        return view('admin.applications.edit', ['application' => CareerApplication::with('career')->findOrFail($id)]);
    }

    private function status(CareerApplication $a): array
    {
        return ['required', Rule::in(array_unique(['pending', 'approved', 'rejected', 'on-hold', $a->status]))];
    }

    public function update(Request $r, $id)
    {
        $a = CareerApplication::findOrFail($id);
        $data = $r->validate(['_version' => 'required|string|size:64', 'full_name' => 'required|string|max:255', 'email' => 'required|email:rfc|max:254', 'phone' => 'nullable|string|max:50', 'address' => 'nullable|string|max:3000', 'other' => 'nullable|string|max:5000', 'start_date' => 'nullable|date_format:Y-m-d', 'internal_notes' => 'nullable|string|max:5000', 'status' => $this->status($a), 'resume_path' => 'nullable|file|mimes:pdf,doc,docx|extensions:pdf,doc,docx|max:4096', 'additional_doc_path' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|extensions:pdf,doc,docx,jpg,jpeg,png|max:4096']);
        $files = array_filter(['resume_path' => $r->file('resume_path'), 'additional_doc_path' => $r->file('additional_doc_path')]);
        unset($data['resume_path'],$data['additional_doc_path']);
        try {
            app(Applications::class)->update($r->user(), (string) $r->session()->get('auth_version'), $a->id, $data['_version'], $data, $files);
        } catch (ProcessingFailure) {
            return response()->json(['message' => 'Document update failed. Existing documents have been retained.'], 503);
        }

        return redirect()->route('applications.show', $a->id)->with('success', 'Application updated.');
    }

    public function updateStatus(Request $r, $id)
    {
        $a = CareerApplication::findOrFail($id);
        $data = $r->validate(['_version' => 'required|string|size:64', 'status' => $this->status($a)]);
        try {
            app(Applications::class)->update($r->user(), (string) $r->session()->get('auth_version'), $a->id, $data['_version'], $data);
        } catch (ProcessingFailure) {
            return response()->json(['message' => 'Application update temporarily unavailable.'], 503);
        }

        return back()->with('success', 'Application status updated.');
    }

    public function destroy(Request $r, $id)
    {
        $data = $r->validate(['_version' => 'required|string|size:64']);
        try {
            app(Applications::class)->delete($r->user(), (string) $r->session()->get('auth_version'), (int) $id, $data['_version']);
        } catch (ProcessingFailure) {
            return response()->json(['message' => 'Application removal temporarily unavailable.'], 503);
        }

        return redirect()->route('admin.applications.index')->with('success', 'Application removed; document cleanup was queued safely.');
    }
}
