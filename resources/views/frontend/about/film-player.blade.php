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
