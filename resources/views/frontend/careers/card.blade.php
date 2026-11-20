<article class="career-card">
<span class="career-badge">Open position</span>
<h2 class="h4">
<a href="{{ route('frontend.careers.show',$job->slug) }}">{{ $job->career_title }}</a>
</h2>
<p class="career-meta">{{ $job->employment_type ?: 'Employment type available on enquiry' }} @if($job->work_type) · {{ $job->work_type }} @endif</p>
<p>{{ \App\Services\Seo\MetadataText::plain($job->career_description,200) }}</p>
<div class="career-actions">
<a href="{{ route('frontend.careers.show',$job->slug) }}">Job details<span class="visually-hidden">: {{ $job->career_title }}</span>
</a>
<a class="btn btn-primary" href="{{ route('frontend.careers.apply',$job->slug) }}">Apply now<span class="visually-hidden">: {{ $job->career_title }}</span>
</a>
</div>
</article>
