@php($photograph = $images['introduction'] ?? asset('img/about/company-1536.webp'))
<div class="about-company-media">
    <img class="about-story-image" src="{{ $photograph }}" alt="{{ $images['introduction'] ? $profile->introduction_image_alt : 'Digital@GC company signage' }}" width="1280" height="580" loading="lazy" decoding="async">
    @if($showVideo)
        <details data-about-film>
            <summary class="about-film-trigger">
                <span class="about-film-trigger__icon"><i class="bi bi-play-fill" aria-hidden="true"></i></span>
                <span class="about-film-trigger__label">Watch our corporate film</span>
            </summary>
            <div class="about-film-content">
                <video controls preload="none" playsinline width="1280" height="720" poster="{{ $photograph }}" aria-label="Gold-Cheers corporate film">
                    @if(is_file(public_path(\App\Services\Corporate\Media::WEBM)))
                        <source src="{{ asset(\App\Services\Corporate\Media::WEBM) }}" type="video/webm">
                    @endif
                    <source src="{{ asset(\App\Services\Corporate\Media::VIDEO) }}" type="video/mp4">
                    <track kind="captions" label="Malay captions" srclang="ms" src="{{ route('about.captions') }}" default>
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
        </details>
        <dialog class="about-film-dialog" id="about-film-dialog" aria-labelledby="about-film-title" data-lenis-prevent>
            <div class="about-film-dialog__heading">
                <h2 id="about-film-title">Corporate film</h2>
                <button class="about-icon-button about-film-close" type="button" aria-label="Close corporate film" autofocus>
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
        </dialog>
    @endif
</div>
