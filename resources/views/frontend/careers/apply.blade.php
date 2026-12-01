@php
    $vacancyLinks = [
        ['url' => route('frontend.careers.index'), 'label' => 'Careers'],
        ['url' => route('frontend.careers.show', $career->slug), 'label' => $career->career_title],
        ['label' => 'Apply'],
    ];
    $personal = [
        ['name' => 'full_name', 'label' => 'Full name', 'maxlength' => 255, 'autocomplete' => 'name', 'required' => true],
        ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'maxlength' => 254, 'autocomplete' => 'email', 'required' => true],
        ['name' => 'phone', 'label' => 'Phone number', 'type' => 'tel', 'maxlength' => 50, 'autocomplete' => 'tel', 'required' => true],
        ['name' => 'start_date', 'label' => 'Expected start date', 'type' => 'date'],
    ];
    $uploadFields = [
        ['name' => 'resume_path', 'label' => 'Resume', 'type' => 'file', 'accept' => '.pdf,.doc,.docx', 'help' => 'PDF, DOC or non-macro DOCX. Maximum 2 MB.', 'required' => true],
        ['name' => 'additional_doc_path', 'label' => 'Additional document', 'type' => 'file', 'accept' => '.pdf,.doc,.docx,.jpg,.jpeg,.png', 'help' => 'Optional. PDF, DOC, DOCX, JPEG or PNG. Maximum 2 MB.'],
    ];
    $recoverableFields = ['full_name', 'email', 'phone', 'start_date', 'address', 'resume_path', 'additional_doc_path', 'other', 'consent'];
@endphp
<x-front-layout>
    <x-slot:head>@vite(['resources/css/recruitment.css', 'resources/js/recruitment.js'])</x-slot:head>
    <div class="careers-public recruitment">
        <x-breadcrumb compact title="Apply" :links="$vacancyLinks" />
        <div class="container career-application">
            <header class="career-page-header">
                <p class="career-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Your application</p>
                <h1>Apply for {{ $career->career_title }}</h1>
                <p class="career-lede">Complete your details below. Fields marked * are required.</p>
            </header>

            <div class="career-summary">
                <i class="bi bi-briefcase" aria-hidden="true"></i>
                <div>
                    <p>{{ $career->career_title }}</p>
                    @include('frontend.careers.meta', ['job' => $career])
                </div>
            </div>

            @if(isset($submissionError) || $errors->any())
                <section class="career-form-errors" role="alert" aria-labelledby="career-error-heading" tabindex="-1" data-career-errors>
                    <h2 id="career-error-heading">{{ isset($submissionError) ? 'Application could not be processed' : 'Check your application' }}</h2>
                    @if(isset($submissionError))<p>{{ $submissionError }}</p>@endif
                    @if($errors->any())
                        <ul>
                            @foreach($errors->getMessages() as $field => $messages)
                                @foreach($messages as $message)
                                    <li>
                                        @if(in_array($field, $recoverableFields, true))
                                            <a href="#{{ $field }}">{{ $message }}</a>
                                        @else
                                            {{ $message }}
                                        @endif
                                    </li>
                                @endforeach
                            @endforeach
                        </ul>
                        <p>Select your files again before resubmitting.</p>
                    @endif
                </section>
            @endif

            <p class="visually-hidden" role="status" data-career-status></p>
            <form method="post" enctype="multipart/form-data" action="{{ route('frontend.careers.submit', $career->slug) }}" class="career-form" data-career-application>
                @csrf
                <input type="hidden" name="submission_token" value="{{ $token }}">

                <section class="career-form-section" aria-labelledby="career-personal">
                    <h2 id="career-personal">1. Personal information</h2>
                    <div class="career-form-grid">
                        @foreach($personal as $field)
                            @include('frontend.careers.field')
                        @endforeach
                    </div>
                    @include('frontend.careers.field', ['field' => ['name' => 'address', 'label' => 'Address', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 3000, 'autocomplete' => 'street-address', 'required' => true]])
                </section>

                <section class="career-form-section" aria-labelledby="career-documents">
                    <h2 id="career-documents">2. Application documents</h2>
                    <p class="career-field-help">Maximum 4 MB combined. Select your files again after a validation error.</p>
                    @foreach($uploadFields as $field)
                        @include('frontend.careers.field')
                    @endforeach
                </section>

                <section class="career-form-section" aria-labelledby="career-additional">
                    <h2 id="career-additional">3. Additional information</h2>
                    @include('frontend.careers.field', ['field' => ['name' => 'other', 'label' => 'Additional information (optional)', 'type' => 'textarea', 'rows' => 4, 'maxlength' => 5000]])
                </section>

                <section class="career-form-section" aria-labelledby="career-consent-title">
                    <h2 id="career-consent-title">4. Privacy and consent</h2>
                    <div class="career-privacy">
                        <h3><i class="bi bi-shield-check" aria-hidden="true"></i> Your information is private</h3>
                        <p id="career-privacy-help">We use your information and documents to assess this application and contact you about recruitment. Access is limited to authorised staff. Provide only information relevant to the vacancy. Use our <a href="{{ url('/contact-us') }}">corporate contact page</a> to ask about your application or its removal.</p>
                        <label class="career-consent" for="consent">
                            <input id="consent" type="checkbox" name="consent" value="1" required
                                @checked(in_array(old('consent'), [1, '1', true, 'yes', 'on', 'true'], true))
                                aria-describedby="career-privacy-help{{ $errors->has('consent') ? ' consent-error' : '' }}"
                                @error('consent') aria-invalid="true" @enderror>
                            <span>I consent to Gold-Cheers processing my information and documents for recruitment purposes. *</span>
                        </label>
                        @error('consent')<p class="career-field-error" id="consent-error">{{ $message }}</p>@enderror
                    </div>
                </section>

                <x-security.recaptcha scope="career_application" />
                <button class="career-button career-submit" type="submit" data-submit-application>
                    <span>Submit application</span> <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </button>
                <p class="career-field-help">You’ll receive a reference when your application is accepted. Keep this page open while your files upload.</p>
            </form>
        </div>
    </div>
</x-front-layout>
