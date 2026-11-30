<div class="about-film-content">
    <video controls preload="none" playsinline width="1280" height="720" {{ $filmRequested ? 'poster' : 'data-poster' }}="{{ $photograph }}" aria-label="Gold-Cheers corporate film">
        @if($filmRequested)
            @include('frontend.about.film-sources')
        @endif
        Your browser does not support HTML video.
    </video>
    <p data-about-film-status role="status" hidden>Press play in the video player to start the film.</p>
    @if($profile->video_transcript)
        <details class="about-transcript">
            <summary>Read the transcript</summary>
            <p>{{ $profile->video_transcript }}</p>
        </details>
    @endif
</div>
@unless($filmRequested)
    <template data-about-film-sources>
        @include('frontend.about.film-sources')
    </template>
@endunless
