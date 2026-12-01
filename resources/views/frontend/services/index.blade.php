<x-front-layout>
    <x-slot:head>
        @vite('resources/css/business-services.css')
        @if(count($clientLogos) > 1)
            @vite('resources/js/business-services.js')
        @endif
    </x-slot:head>
    <div class="business-services">
        <x-breadcrumb compact title="Business Services" :links="[['label' => 'Business Services']]"/>
        <section class="container bs-hero">
            <div>
                <p class="bs-eyebrow">Built Around Your Business</p>
                <h1>Technology that moves your business forward.</h1>
                <p class="bs-lead">From strategic planning to implementation, we help organisations transform challenges into intelligent digital solutions.</p>
                <div class="bs-actions">
                    <a class="bs-button" href="#service-catalogue">Explore Our Expertise <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
                    <a class="bs-text-link" href="/contact-us">Talk to Our Team <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                </div>
            </div>
            <div class="bs-hero-image">
                <img src="{{ asset('img/services/hero-1120.webp') }}"
                    srcset="{{ asset('img/services/hero-560.webp') }} 560w, {{ asset('img/services/hero-1120.webp') }} 1120w"
                    sizes="(min-width: 1360px) 600px, (min-width: 900px) 46vw, calc(100vw - 40px)"
                    width="1120" height="840" alt="" fetchpriority="high" decoding="async">
            </div>
        </section>

        <section class="bs-value">
            <div class="container">
                <ul class="bs-values">
                    @foreach([
                        ['compass', 'Strategic Thinking', 'Define the problem and the outcomes that matter.'],
                        ['sliders', 'Tailored Solutions', 'Shape the work around your systems and teams.'],
                        ['people', 'Long-term Partnership', 'Build with handover and future improvements in mind.'],
                    ] as [$icon, $label, $description])
                        <li>
                            <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
                            <div><strong>{{ $label }}</strong><p>{{ $description }}</p></div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="bs-band" id="service-catalogue" tabindex="-1" aria-labelledby="service-catalogue-title">
            <div class="container">
                <h2 id="service-catalogue-title">Solutions for every stage of your digital journey.</h2>
                @if($services->isEmpty())
                    <p class="bs-empty">There are no services listed at the moment. <a href="/contact-us">Contact our team</a> to discuss what you need.</p>
                @else
                    <div class="bs-catalogue">
                        @foreach($services as $item)
                            <article class="bs-card" aria-labelledby="service-card-{{ $item->id }}">
                                <img src="{{ \App\Support\PublicImages::url($item->file_path, 'img/services/cover-fallback-800.webp') }}"
                                    width="800" height="500" alt="" loading="lazy" decoding="async">
                                <div class="bs-card-content">
                                    <i class="{{ $item->service_icon }}" aria-hidden="true"></i>
                                    <h3 id="service-card-{{ $item->id }}">{{ $item->service_title }}</h3>
                                    <p>{{ Str::limit($item->service_desc, 140, '...') }}</p>
                                    <a class="bs-card-link" href="{{ route('services.show', $item->service_slug) }}"
                                        aria-label="Explore Service: {{ $item->service_title }}">Explore Service <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="container bs-section" aria-labelledby="delivery-principles">
            <h2 id="delivery-principles">Our delivery approach.</h2>
            <ol class="bs-principles">
                @foreach([
                    'Discover' => 'Understand your goals, constraints and current systems.',
                    'Design' => 'Agree on the scope and shape the solution together.',
                    'Deliver' => 'Build, test and review the work in stages.',
                    'Support' => 'Plan handover and discuss what comes next.',
                ] as $step => $description)
                    <li><span aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $step }}</h3><p>{{ $description }}</p></li>
                @endforeach
            </ol>
        </section>

        @include('frontend.services.client-logos')

        <section class="bs-dark bs-consult">
            <div class="container">
                <div class="bs-wrap">
                    <h2>Your next transformation starts with a conversation.</h2>
                    <a class="bs-button" href="/contact-us">Discuss Your Project <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                </div>
            </div>
            
        </section>
    </div>
</x-front-layout>
