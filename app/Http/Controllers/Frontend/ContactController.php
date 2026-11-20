<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Website\ContactRequest;
use App\Services\Website\ContactSubmissions;
use App\Services\Website\ProcessingFailure;
use App\Services\Website\SubmissionTokens;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index(Request $r)
    {
        return view('frontend.contact', ['submissionToken' => app(SubmissionTokens::class)->issue($r, 'contact')]);
    }

    public function store(ContactRequest $r)
    {
        $key = app(SubmissionTokens::class)->key($r, 'contact');
        try {
            app(ContactSubmissions::class)->accept($key, $r->validated());
        } catch (ProcessingFailure) {
            $r->session()->flashInput($r->only(['full_name', 'email', 'phone', 'subject', 'message']));

            return response()->view('frontend.contact', ['submissionToken' => $r->input('submission_token'), 'submissionError' => 'Your message was not accepted. Please try again shortly.'], 503);
        }

        return redirect('/contact-us')->with('success', 'Your message has been received. Our team can review it even if email delivery is delayed.');
    }
}
