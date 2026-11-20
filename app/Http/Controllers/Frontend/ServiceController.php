<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Website\ContactRequest;
use App\Models\Service;
use App\Services\Website\ContactSubmissions;
use App\Services\Website\ProcessingFailure;
use App\Services\Website\SubmissionTokens;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index()
    {
        return view('frontend.services.index');
    }

    public function show(Request $r, string $slug)
    {
        $service = Service::where('service_slug', $slug)->firstOrFail();

        return view('frontend.services.show', ['service' => $service, 'submissionToken' => app(SubmissionTokens::class)->issue($r, 'quote:'.$service->id)]);
    }

    public function quote(ContactRequest $r, string $slug)
    {
        $service = Service::where('service_slug', $slug)->firstOrFail();
        $key = app(SubmissionTokens::class)->key($r, 'quote:'.$service->id);
        try {
            app(ContactSubmissions::class)->accept($key, $r->validated(), $service->id);
        } catch (ProcessingFailure) {
            $r->session()->flashInput($r->only(['full_name', 'email', 'phone', 'message']));

            return response()->view('frontend.services.show', ['service' => $service, 'submissionToken' => $r->input('submission_token'), 'submissionError' => 'Your quotation request was not accepted. Please try again shortly.'], 503);
        }

        return redirect()->route('services.show', $service->service_slug)->with('success', 'Your quotation request has been received. Our team can review it even if email delivery is delayed.');
    }
}
