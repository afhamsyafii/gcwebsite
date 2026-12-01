@if($clientLogos)
    <section class="container bs-section bs-clients" id="client-logos" aria-labelledby="client-logos-heading" data-client-logos>
        <header class="bs-clients-intro">
            <p class="bs-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Our Clients</p>
            <h2 id="client-logos-heading">Who we have served.</h2>
            <p>Working with businesses and organisations to deliver meaningful digital solutions.</p>
        </header>
        <div class="swiper bs-client-track" id="client-logo-track" data-client-track>
            <ul class="swiper-wrapper bs-client-list" role="list">
                @foreach($clientLogos as $logo)
                    <li class="swiper-slide" role="listitem">
                        @if($logo['website'])
                            <a class="bs-client-card" href="{{ $logo['website'] }}">
                        @else
                            <div class="bs-client-card">
                        @endif
                            <img src="{{ $logo['image'] }}" width="120" height="60" alt="" loading="lazy" decoding="async">
                            <span>{{ $logo['name'] }}</span>
                        @if($logo['website'])
                            </a>
                        @else
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
        @if(count($clientLogos) > 1)
            <div class="bs-client-controls" data-client-controls hidden>
                <div class="bs-client-indicator" data-client-pagination aria-hidden="true"></div>
                <div class="bs-client-buttons">
                    <button type="button" data-client-pause aria-controls="client-logo-track" aria-label="Pause client logo autoplay">
                        <i class="bi bi-pause-fill" aria-hidden="true"></i>
                    </button>
                    <button type="button" data-client-previous aria-controls="client-logo-track" aria-label="Previous client logos">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" data-client-next aria-controls="client-logo-track" aria-label="Next client logos">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        @endif
    </section>
@endif
@if($clientLogoPrevious || $clientLogoNext)
    <nav @unless($clientLogos) id="client-logos" @endunless class="container bs-client-pages" aria-label="Client logo pages">
        @if($clientLogoPrevious)<a class="bs-text-link" href="{{ $clientLogoPrevious }}#client-logos">Previous client page</a>@endif
        @if($clientLogoNext)<a class="bs-text-link" href="{{ $clientLogoNext }}#client-logos">More client logos</a>@endif
    </nav>
@endif
