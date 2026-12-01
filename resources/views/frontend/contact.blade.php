@php
    $channels = [
        'email' => ['Email', 'envelope', \App\Support\ContactLinks::email($company->email)],
        'phone' => ['Telephone', 'telephone', \App\Support\ContactLinks::phone($company->phone)],
        'address' => ['Office address', 'geo-alt', null],
        'operating_hour' => ['Business hours', 'clock', null],
    ];
    $socials = [];
    foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'] as $channel => $label) {
        if ($url = \App\Support\ContactLinks::social($channel, $company->{$channel})) {
            $socials[$channel] = [$label, $url];
        }
    }
    $map = $company->map_embed;
    $directions = \App\Support\ContactLinks::directions($company->address);
@endphp
<x-front-layout :company="$company">
    <x-slot:head>@vite(['resources/css/contact-centre.css', 'resources/js/contact-centre.js'])</x-slot:head>
    <div class="contact-public">
        <x-breadcrumb compact title="Contact Us" :links="[['label' => 'Contact Us']]" />

        <header class="container contact-intro">
            <p class="contact-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Contact Gold-Cheers</p>
            <div class="contact-intro__content">
                <h1>Let's start a conversation.</h1>
                <p>Have a business challenge, a project in mind or a question about our solutions? We'd like to hear from you.</p>
            </div>
            <a class="contact-intro__jump" href="#contact"><i class="bi bi-arrow-down" aria-hidden="true"></i> Get in touch with our team</a>
        </header>

        <section id="contact" class="container contact-workspace" aria-label="Contact information and enquiry form" tabindex="-1">
            <section class="contact-details" aria-labelledby="contact-details-title">
                <p class="contact-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Get in touch</p>
                <h2 id="contact-details-title">We're here to help.</h2>
                @if(collect($channels)->keys()->contains(fn ($field) => filled($company->{$field})))
                    <p class="contact-supporting">Connect with our team through your preferred communication channel.</p>
                    <dl class="contact-methods">
                        @foreach($channels as $field => [$label, $icon, $link])
                            @if(filled($company->{$field}))
                                <div>
                                    <dt><i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ $label }}</dt>
                                    <dd>
                                        @if($link)
                                            <a href="{{ $link }}">{{ $company->{$field} }}</a>
                                        @else
                                            <span>{{ $company->{$field} }}</span>
                                        @endif
                                    </dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                @else
                    <p class="contact-supporting">Use the enquiry form to get in touch with our team.</p>
                @endif

                @if($socials !== [])
                    <div class="contact-social">
                        <h3>Follow our journey</h3>
                        <ul role="list">
                            @foreach($socials as $channel => [$label, $url])
                                <li><a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }}"><i class="bi bi-{{ $channel }}" aria-hidden="true"></i></a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>

            @include('frontend.contact.form')
        </section>

        @if($directions || $map)
            <section class="container contact-location" aria-labelledby="contact-location-title">
                <p class="contact-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Find us</p>
                <h2 id="contact-location-title">Visit our office.</h2>

                <div class="contact-location__layout">
                    <div class="contact-location__details">
                        @if(filled($company->company_name))<h3>{{ $company->company_name }}</h3>@endif
                        @if($directions)<address>{{ $company->address }}</address>@endif
                        @if(filled($company->operating_hour))
                            <dl class="contact-office-hours">
                                <dt><i class="bi bi-clock" aria-hidden="true"></i> Operating hours</dt>
                                <dd>{{ $company->operating_hour }}</dd>
                            </dl>
                        @endif

                        @if($directions)
                            <a class="contact-button contact-button--outline" href="{{ $directions }}" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-sign-turn-right" aria-hidden="true"></i> Get directions
                            </a>
                        @endif
                    </div>

                    @if($map)
                        <div class="contact-map" data-office-map="{{ $map }}">
                            <div class="contact-map__surface" id="contact-map-surface" tabindex="-1" role="group" aria-label="Office map">
                                <div class="contact-map__placeholder">
                                    <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                                    <button class="contact-button contact-map__load" type="button" aria-controls="contact-map-surface" hidden>Load office map</button>
                                    <noscript><p>Enable JavaScript to load the map on this page.</p></noscript>
                                </div>
                            </div>
                            <p class="contact-map__status" role="status">Loading the map connects to Google Maps.</p>
                        </div>
                    @else
                        <div class="contact-map__surface contact-map__placeholder contact-map__fallback">
                            <i class="bi bi-geo-alt" aria-hidden="true"></i>
                            <p>Use Get directions to find the office.</p>
                        </div>
                    @endif
                </div>
            </section>
        @endif
    </div>
</x-front-layout>
