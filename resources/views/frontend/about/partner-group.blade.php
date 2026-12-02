<section id="about-{{ $key }}-partners" class="about-partner-group" data-about-partners aria-labelledby="about-{{ $key }}-partners-title">
    <div class="about-partner-group__header">
        <h3 id="about-{{ $key }}-partners-title">{{ $title }}</h3>
        <div class="about-partner-controls" data-about-controls hidden>
            <button class="about-icon-button" type="button" data-about-previous aria-label="Previous logos for {{ $title }}" aria-controls="about-{{ $key }}-logos">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            <button class="about-icon-button" type="button" data-about-next aria-label="Next logos for {{ $title }}" aria-controls="about-{{ $key }}-logos">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <button class="about-icon-button" type="button" data-about-pause aria-label="Pause {{ $title }} autoplay" aria-controls="about-{{ $key }}-logos">
                <i class="bi bi-pause-fill" aria-hidden="true"></i>
            </button>
        </div>
    </div>
    @if($partners->isNotEmpty())
        <div id="about-{{ $key }}-logos" class="swiper about-partner-track" data-about-carousel tabindex="0" role="group" aria-label="{{ $title }} logos">
            <ul class="swiper-wrapper about-partners" role="list">
                @foreach($partners as $partner)
                    <li class="swiper-slide" role="listitem">
                        @if($image = \App\Services\Website\OrganisationLogoFiles::url($partner->file_path))
                            <img src="{{ $image }}" alt="" width="144" height="65" loading="lazy" decoding="async">
                        @endif
                        <span>{{ $partner->name }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    @if($partners->hasPages() || $partners->cursor())
        <nav class="about-partner-pagination" aria-label="{{ $title }} pages">
            @if($partners->isEmpty())
                <a href="{{ $partners->url(null) }}">Return to first logos</a>
            @else
                @if($url = $partners->previousPageUrl())
                    <a href="{{ $url }}">Previous page of logos</a>
                @endif
                @if($url = $partners->nextPageUrl())
                    <a href="{{ $url }}">Next page of logos</a>
                @endif
            @endif
        </nav>
    @endif
</section>
