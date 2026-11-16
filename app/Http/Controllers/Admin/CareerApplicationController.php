<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Career;
use App\Models\CareerApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CareerApplicationController extends Controller
{
    /**
     * Display a listing of applications with optional filtering by career.
     */
    public function index()
    {
        $careerFilter = request('career');
        $careers = Career::all();

        $applications = CareerApplication::with('career')
            ->when($careerFilter, function ($query) use ($careerFilter) {
                $query->whereHas('career', function ($q) use ($careerFilter) {
                    $q->where('title', $careerFilter); // Correct field
                });
            })
            ->latest()
            ->paginate(10);

        return view('admin.applications.index', [
            'applications' => $applications,
            'careers' => $careers,
            'selectedCareer' => $careerFilter,
        ]);
    }

    /**
     * Display a specific application.
     */
    public function show($id)
    {
        $application = CareerApplication::with('career')->findOrFail($id);

        return view('applications.show', compact('application'));
    }

    /**
     * Show the form for editing an application.
     */
    public function edit($id)
    {
        $application = CareerApplication::findOrFail($id);

        return view('admin.applications.edit', compact('application'));
    }

    /**
     * Update the specified application.
     */
    public function update(Request $request, $id)
    {
        $application = CareerApplication::findOrFail($id);

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'required|string|max:50',
            'address' => 'required|string',
            'other' => 'nullable|string',
            'status' => 'required|in:pending,approved,rejected',
            'resume_path' => 'nullable|file|mimes:pdf,doc,docx|extensions:pdf,doc,docx|max:4096',
            'additional_doc_path' => 'nullable|file|mimes:pdf,doc,docx,jpg,png|extensions:pdf,doc,docx,jpg,png|max:4096',
        ]);

        // Handle resume upload
        if ($request->hasFile('resume_path')) {
            if ($application->resume_path && Storage::disk('local')->exists($application->resume_path)) {
                Storage::disk('local')->delete($application->resume_path);
            }
            $validated['resume_path'] = $request->file('resume_path')->store('resumes', 'local');
        }

        // Handle additional doc upload
        if ($request->hasFile('additional_doc_path')) {
            if ($application->additional_doc_path && Storage::disk('local')->exists($application->additional_doc_path)) {
                Storage::disk('local')->delete($application->additional_doc_path);
            }
            $validated['additional_doc_path'] = $request->file('additional_doc_path')->store('additional_docs', 'local');
        }

        $application->update($validated);

        return redirect()->route('applications.show', $application->id)
            ->with('success', 'Application updated successfully!');
    }

    /**
     * Remove a specific application.
     */
    public function destroy($id)
    {
        $application = CareerApplication::findOrFail($id);

        if ($application->resume_path && Storage::disk('local')->exists($application->resume_path)) {
            Storage::disk('local')->delete($application->resume_path);
        }

        if ($application->additional_doc_path && Storage::disk('local')->exists($application->additional_doc_path)) {
            Storage::disk('local')->delete($application->additional_doc_path);
        }

        $application->delete();

        return redirect()->route('admin.applications.index')
            ->with('success', 'Application deleted successfully!');
    }

    /**
     * Update application status only.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $application = CareerApplication::findOrFail($id);
        $application->status = $request->status;
        $application->save();

        return redirect()->back()->with('success', 'Application status updated successfully!');
    }
}
