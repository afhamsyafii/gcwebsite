@php($action = ($compact ?? false) ? 'View role' : 'View position')
<article class="career-card">
    <div>
        <h3>{{ $job->career_title }}</h3>
        @include('frontend.careers.meta', ['job' => $job])
        @unless($compact ?? false)
            @if($excerpt = \App\Services\Seo\MetadataText::plain($job->getRawOriginal('career_description'), 145))
                <p class="career-excerpt">{{ $excerpt }}</p>
            @endif
        @endunless
    </div>
    <a class="career-button career-button--outline" href="{{ route('frontend.careers.show', $job->slug) }}" aria-label="{{ $action.': '.$job->career_title }}">
        {{ $action }}
        <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
    </a>
</article>
