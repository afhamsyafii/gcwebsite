<x-page-layout>
<section class="container py-5 careers-public">
<link rel="stylesheet" href="{{ asset('css/careers.css') }}">
<nav aria-label="Careers breadcrumbs">
<a href="/">Home</a> / <span aria-current="page">Careers</span>
</nav>
<header class="career-intro">
<span class="career-eyebrow">Grow with Gold-Cheers</span>
<h1>Build your next chapter with us</h1>
<p>Explore opportunities to contribute, collaborate and help businesses move forward through technology.</p>
</header>
@if(session('career_reference'))<div class="alert alert-success" role="status">
<h2 class="h5">Application received</h2>
<p>Thank you. Your application was submitted successfully. Keep this reference for your records: <strong>{{ session('career_reference') }}</strong>.</p>
</div>
@endif
<form method="get" class="career-filters" action="{{ route('frontend.careers.index') }}">
<div>
<label for="q">Search vacancies</label>
<input id="q" name="q" type="search" maxlength="120" value="{{ request('q') }}">
</div>
<div>
<label for="employment_type">Employment type</label>
<select id="employment_type" name="employment_type">
<option value="">All employment types</option>
@foreach($employmentTypes as $type)<option @selected(request('employment_type')===$type)>{{ $type }}</option>
@endforeach</select>
</div>
<div>
<label for="work_type">Work arrangement</label>
<select id="work_type" name="work_type">
<option value="">All arrangements</option>
@foreach($workTypes as $type)<option @selected(request('work_type')===$type)>{{ $type }}</option>
@endforeach</select>
</div>
<button class="btn btn-primary">Find opportunities</button>
<a href="{{ route('frontend.careers.index') }}">Clear filters</a>
</form>
<h2 class="h3 mb-4">Open positions <small>({{ $jobs->total() }})</small>
</h2>
<div class="career-grid">
@forelse($jobs as $job)@include('frontend.careers.card')@empty<div class="career-empty">
<h3 class="h4">{{ request()->hasAny(['q','employment_type','work_type']) ? 'No matching vacancies' : 'No open vacancies right now' }}</h3>
<p>Please check back for new opportunities or adjust your filters.</p>
</div>
@endforelse</div>
<div class="mt-5">{{ $jobs->links('pagination::bootstrap-5') }}</div>
</section>
</x-page-layout>
