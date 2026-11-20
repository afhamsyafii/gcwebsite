<x-page-layout>
<section class="container py-5 careers-public">
<link rel="stylesheet" href="{{ asset('css/careers.css') }}">
<nav aria-label="Careers breadcrumbs">
<a href="{{ route('frontend.careers.index') }}">Careers</a> / <a href="{{ route('frontend.careers.show',$career->slug) }}">{{ $career->career_title }}</a> / Apply</nav>
<header class="career-intro">
<span class="career-eyebrow">Your next opportunity</span>
<h1>Apply for {{ $career->career_title }}</h1>
<p>Fields marked * are required. Your application and documents will be reviewed privately by authorized recruitment staff.</p>
</header>
@if(isset($submissionError))<div class="alert alert-danger" role="alert">{{ $submissionError }}</div>
@endif
@if($errors->any())<div class="alert alert-danger" role="alert">
<p>Please correct the following:</p>
<ul>
@foreach($errors->all() as $error)<li>{{ $error }}</li>
@endforeach</ul>
</div>
@endif
<form method="post" enctype="multipart/form-data" action="{{ route('frontend.careers.submit',$career->slug) }}" class="career-form" data-career-application>
@csrf<input type="hidden" name="submission_token" value="{{ $token }}">
<div class="career-form-grid">
@foreach(['full_name'=>['Full name','text',255],'email'=>['Email address','email',254],'phone'=>['Phone number','tel',50]] as $field=>$info)<div>
<label for="{{ $field }}">{{ $info[0] }} *</label>
<input id="{{ $field }}" name="{{ $field }}" type="{{ $info[1] }}" maxlength="{{ $info[2] }}" value="{{ old($field) }}" required autocomplete="{{ ['full_name'=>'name','email'=>'email','phone'=>'tel'][$field] }}" @error($field)aria-invalid="true"@enderror>
</div>
@endforeach
<div>
<label for="start_date">Expected start date</label>
<input id="start_date" name="start_date" type="date" value="{{ old('start_date') }}">
</div>
</div>
<div>
<label for="address">Address *</label>
<textarea id="address" name="address" maxlength="3000" rows="3" autocomplete="street-address" required>{{ old('address') }}</textarea>
</div>
<div>
<label for="resume_path">Resume *</label>
<input id="resume_path" name="resume_path" type="file" accept=".pdf,.doc,.docx" required aria-describedby="resume-help">
<p id="resume-help" class="small">PDF, DOC or non-macro DOCX, maximum 2 MB. Files must be selected again after a validation error.</p>
</div>
<div>
<label for="additional_doc_path">Additional document</label>
<input id="additional_doc_path" name="additional_doc_path" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" aria-describedby="additional-help">
<p id="additional-help" class="small">Optional PDF, DOC, DOCX, JPEG or PNG, maximum 2 MB. Combined uploads: 4 MB.</p>
</div>
<div>
<label for="other">Additional information</label>
<textarea id="other" name="other" maxlength="5000" rows="4">{{ old('other') }}</textarea>
</div>
<section class="career-privacy" aria-label="Application privacy">
<h2 class="h5">How we use your application</h2>
<p>We use the details and documents you provide to assess this application and contact you about recruitment. Access is limited to authorized staff. Please provide only information relevant to this vacancy; do not include unrelated sensitive information. Contact us using the <a href="/contact-us">corporate contact page</a> for questions about your application or its removal.</p>
<label class="career-consent">
<input type="checkbox" name="consent" value="1" required @checked(old('consent'))> I consent to Gold-Cheers processing the information and documents I submit for recruitment purposes. *</label>
</section>
<button class="btn btn-primary" type="submit" data-submit-application>Submit application</button>
<p class="small mt-3">You will receive a confirmation reference when your submission is accepted. Do not refresh or close the page while it is uploading.</p>
</form>
<script src="{{ asset('js/careers.js') }}" defer>
</script>
</section>
</x-page-layout>
