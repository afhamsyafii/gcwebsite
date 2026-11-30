<x-front-layout :company="$company">
    <x-slot:head>@vite(['resources/css/business-services.css', 'resources/js/business-services.js'])</x-slot:head>
    @php
        $navigation = array_filter([
            'overview' => $overview !== '' ? 'Overview' : null,
            'benefits' => $benefits->isNotEmpty() ? 'Benefits' : null,
            'capabilities' => $capabilities->isNotEmpty() ? 'Capabilities' : null,
            'approach' => $process->isNotEmpty() ? 'Our Approach' : null,
            'service-faqs' => $faqs->isNotEmpty() ? 'FAQs' : null,
            'service-form' => 'Request a Quote',
        ]);
    @endphp
    <div class="business-services">
        
        <x-breadcrumb compact :title="$service->service_title" :links="[
            ['label' => 'Business Services', 'url' => route('services.catalogue')],
            ['label' => $service->service_title],
        ]"/>

        <section class="bs-dark">
            <div class="container bs-hero bs-detail-hero">
                <div>
                    <i class="{{ $service->service_icon }} bs-hero-icon" aria-hidden="true"></i>
                    <h1>{{ $service->service_title }}</h1>
                    @if($service->hero_tagline)<p class="bs-tagline">{{ $service->hero_tagline }}</p>@endif
                    <p class="bs-lead">{{ $service->service_desc }}</p>
                    <div class="bs-actions">
                        <a class="bs-button" href="#service-form">Request a Quote <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
                        @if($capabilities->isNotEmpty())
                            <a class="bs-text-link" href="#capabilities">Explore Capabilities <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
                        @elseif($overview !== '')
                            <a class="bs-text-link" href="#overview">Learn More <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
                        @endif
                    </div>
                </div>
                <div class="bs-hero-image">
                    <img src="{{ \App\Support\PublicImages::url($service->file_path, 'img/services/cover-fallback-800.webp') }}"
                        width="800" height="500" alt="" fetchpriority="high" decoding="async">
                </div>
            </div>
        </section>

        <nav class="bs-section-nav" aria-label="On this page">
            <ul class="container">
                @foreach($navigation as $anchor => $label)<li><a href="#{{ $anchor }}">{{ $label }}</a></li>@endforeach
            </ul>
        </nav>

        <div class="container"></div>
        @if($overview !== '' || $benefits->isNotEmpty())
            <div @class(['bs-wrap bs-section bs-overview-layout', 'bs-overview-layout--split' => $overview !== '' && $benefits->isNotEmpty()])>
                @if($overview !== '')
                    <section id="overview" tabindex="-1" aria-labelledby="overview-title">
                        <div class="container">
                            <h2 id="overview-title">Service overview.</h2>
                            <div class="bs-rich">{!! $overview !!}</div>
                        </div>
                    </section>
                @endif
                @if($benefits->isNotEmpty())
                    <section class="bs-benefits" id="benefits" tabindex="-1" aria-labelledby="benefits-title">
                        <h2 id="benefits-title">Key benefits</h2>
                        <ul>
                            @foreach($benefits as $benefit)
                                <li><i class="bi bi-check2" aria-hidden="true"></i><div><h3>{{ $benefit->title }}</h3><p>{{ $benefit->description }}</p></div></li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        @endif

        @if($capabilities->isNotEmpty())
            <section class="bs-band" id="capabilities" tabindex="-1" aria-labelledby="capabilities-title">
                <div class="container">
                    <h2 id="capabilities-title">Our capabilities.</h2>
                    <ul class="bs-capabilities">
                        @foreach($capabilities as $capability)
                            <li>
                                @if($capability->icon)<i class="{{ $capability->icon }}" aria-hidden="true"></i>@endif
                                <h3>{{ $capability->title }}</h3><p>{{ $capability->description }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        @if($process->isNotEmpty())
            <section class="container bs-section" id="approach" tabindex="-1" aria-labelledby="approach-title">
                <h2 id="approach-title">Our approach.</h2>
                <ol class="bs-process">
                    @foreach($process as $step)
                        <li><span aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div><h3>{{ $step->title }}</h3><p>{{ $step->description }}</p></div></li>
                    @endforeach
                </ol>
            </section>
        @endif

        @if($faqs->isNotEmpty())
            <section class="bs-band bs-faq" id="service-faqs" tabindex="-1" aria-labelledby="service-faq-title">
                <div class="container">
                    <h2 id="service-faq-title">Frequently asked questions</h2>
                    @foreach($faqs as $faq)
                        <details>
                            <summary>{{ $faq['question'] }} <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                            <div class="bs-rich">{!! $faq['answer'] !!}<p><a href="{{ route('faqs.show', $faq['slug']) }}">Read the full FAQ</a></p></div>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif

        @include('frontend.services.quotation')

        @if($otherServices->isNotEmpty())
            <section class="container bs-section" aria-labelledby="other-services">
                <h2 id="other-services">Other services</h2>
                <ul class="bs-other">
                    @foreach($otherServices as $item)
                        <li><a href="{{ route('services.show', $item->service_slug) }}"><i class="{{ $item->service_icon }}" aria-hidden="true"></i><span>{{ $item->service_title }}</span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-front-layout>
