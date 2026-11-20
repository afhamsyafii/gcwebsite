<x-page-layout>
<article class="container py-5 careers-public">
<link rel="stylesheet" href="{{ asset('css/careers.css') }}">
<nav aria-label="Careers breadcrumbs">
<a href="/">Home</a> / <a href="{{ route('frontend.careers.index') }}">Careers</a> / <span aria-current="page">{{ $career->career_title }}</span>
</nav>
<header class="career-intro">
<span class="career-eyebrow">Open opportunity</span>
<h1>{{ $career->career_title }}</h1>
<p class="career-meta">{{ $career->employment_type }} @if($career->work_type) · {{ $career->work_type }} @endif</p>
<a class="btn btn-primary" href="{{ route('frontend.careers.apply',$career->slug) }}">Apply now</a>
</header>
<div class="career-description">{!! $career->career_description !!}</div>
<p class="mt-4">
<a href="{{ route('frontend.careers.index') }}">← Back to Careers</a>
</p>
@if($openPosition->isNotEmpty())<section class="mt-5 pt-4 border-top" aria-label="Other open positions">
<h2 class="h3 mb-4">Other open positions</h2>
<div class="career-grid">
@foreach($openPosition as $job)@include('frontend.careers.card')@endforeach</div>
</section>
@endif</article>
</x-page-layout>
