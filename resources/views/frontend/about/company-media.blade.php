@php
    $photograph = $images['introduction'] ?? asset('img/about/company-1536.webp');
    $partnerPages = [];
    foreach ($partnerGroups as $key => [, $partners]) {
        if ($cursor = $partners->cursor()) {
            $partnerPages[$key.'_partners'] = $cursor->encode();
        }
    }
@endphp
<div class="about-company-media">
    <img class="about-story-image" src="{{ $photograph }}" alt="{{ $images['introduction'] ? $profile->introduction_image_alt : 'Digital@GC company signage' }}" width="1280" height="580" loading="lazy" decoding="async">
    @if($showVideo && $filmRequested)
        <section id="about-film-player" class="about-film-inline" aria-labelledby="about-film-inline-title" tabindex="-1">
            <h3 id="about-film-inline-title">Corporate film</h3>
            @include('frontend.about.film-player')
            <a class="about-text-link" href="{{ url()->query(request()->url(), $partnerPages) }}#company-story">Close the film</a>
        </section>
    @elseif($showVideo)
        <a class="about-film-trigger" data-about-film-link href="{{ url()->query(request()->url(), $partnerPages + ['corporate_film' => 1]) }}#about-film-player">
            <span class="about-film-trigger__icon"><i class="bi bi-play-fill" aria-hidden="true"></i></span>
            <span class="about-film-trigger__label">Watch our corporate film</span>
        </a>
        <template data-about-film-template>
            @include('frontend.about.film-player')
        </template>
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
