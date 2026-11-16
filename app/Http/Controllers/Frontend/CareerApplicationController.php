<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Career;
use App\Models\CareerApplication;
use App\Models\Notification;
use Illuminate\Http\Request;

class CareerApplicationController extends Controller
{
    /**
     * Show the application form for a specific career.
     */
    public function create($slug)
    {
        $career = Career::where('slug', $slug)->firstOrFail();

        return view('frontend.careers.apply', compact('career'));
    }

    /**
     * Store a newly created career application.
     */
    public function store(Request $request, $slug)
    {
        $career = Career::where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'required|string|max:50',
            'address' => 'required|string',
            'start_date' => 'nullable|date',
            'resume_path' => 'required|file|mimes:pdf,doc,docx|extensions:pdf,doc,docx|max:2048',
            'additional_doc_path' => 'nullable|file|mimes:pdf,doc,docx,jpg,png|extensions:pdf,doc,docx,jpg,png|max:2048',
            'other' => 'nullable|string',
        ]);

        // Handle file uploads
        if ($request->hasFile('resume_path')) {
            $validated['resume_path'] = $request->file('resume_path')->store('resumes', 'local');
        }

        if ($request->hasFile('additional_doc_path')) {
            $validated['additional_doc_path'] = $request->file('additional_doc_path')->store('additional_docs', 'local');
        }

        $validated['career_id'] = $career->id;
        $validated['status'] = CareerApplication::STATUS_PENDING;

        // Create application
        $application = CareerApplication::create($validated);

        // Create admin notification
        Notification::create([
            'type' => 'job',
            'title' => 'New Job Application',
            'message' => $application->full_name.' applied for '.$career->title.'.',
            'link' => route('applications.show', $application->id),
            'is_read' => false,
        ]);

        return redirect('/careers/'.$career->slug)
            ->with('success', 'Your application has been submitted successfully!');
    }
}
