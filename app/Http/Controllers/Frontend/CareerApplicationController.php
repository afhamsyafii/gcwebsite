<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Careers\SubmissionRequest;
use App\Models\Career;
use App\Services\Careers\Applications;
use App\Services\Careers\ProcessingFailure;
use App\Services\Careers\SubmissionTokens;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CareerApplicationController extends Controller
{
    public function create(Request $r, string $slug)
    {
        $career = Career::open()->where('slug', $slug)->firstOrFail();
        $token = app(SubmissionTokens::class)->issue($r, $career->id);

        return view('frontend.careers.apply', compact('career', 'token'));
    }

    public function store(SubmissionRequest $r, string $slug)
    {
        $career = Career::open()->where('slug', $slug)->firstOrFail();
        $data = $r->validated();
        $key = app(SubmissionTokens::class)->key($r, $career->id, $data['submission_token']);
        try {
            $reference = app(Applications::class)->submit($career->id, $key, $data, array_filter(['resume_path' => $r->file('resume_path'), 'additional_doc_path' => $r->file('additional_doc_path')]), $r->input('g-recaptcha-response'));
        } catch (ValidationException $failure) {
            throw $failure->redirectTo(route('frontend.careers.apply', $slug));
        } catch (ProcessingFailure) {
            $r->session()->flashInput($r->only(['full_name', 'email', 'phone', 'address', 'other', 'start_date', 'consent']));

            return response()->view('frontend.careers.apply', ['career' => $career, 'token' => $data['submission_token'], 'submissionError' => 'Your application was not accepted. Please retry; select your files again.'], 503);
        }

        return redirect()->route('frontend.careers.index')->with('career_reference', $reference);
    }
}
