<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Website\ContactRequest;
use App\Models\CompanyDetails;
use App\Services\Website\ContactSubmissions;
use App\Services\Website\ProcessingFailure;
use App\Services\Website\SubmissionTokens;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContactController extends Controller
{
    public const CONFIRMATION = 'contact_enquiry_accepted';

    public function index(Request $r): View
    {
        if ($r->session()->get(self::CONFIRMATION) === true) {
            return view('frontend.contact-confirmation');
        }

        return view('frontend.contact', $this->formData(app(SubmissionTokens::class)->issue($r, 'contact')));
    }

    public function store(ContactRequest $r)
    {
        try {
            $key = app(SubmissionTokens::class)->key($r, 'contact');
        } catch (ValidationException $failure) {
            throw $failure->redirectTo(route('contact.index'));
        }
        try {
            app(ContactSubmissions::class)->accept($key, $r->validated(), captchaToken: $r->input('g-recaptcha-response'));
        } catch (ValidationException $failure) {
            throw $failure->redirectTo(route('contact.index'));
        } catch (ProcessingFailure) {
            $r->session()->flashInput($r->only(['full_name', 'email', 'phone', 'subject', 'message']));

            return response()->view('frontend.contact', $this->formData($r->validated('submission_token')) + [
                'submissionError' => 'Your enquiry was not accepted. Please try submitting it again.',
            ], 503);
        }

        return redirect()->route('contact.index')->with(self::CONFIRMATION, true);
    }

    private function formData(string $token): array
    {
        return [
            'company' => CompanyDetails::first() ?? new CompanyDetails(['brand_name' => 'Gold-Cheers']),
            'submissionToken' => $token,
        ];
    }
}
