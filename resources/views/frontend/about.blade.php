@php
    $brand = $company->brand_name ?: 'Gold-Cheers';
    $heroHeading = preg_split('/\R/u', trim($profile->hero_heading ?: 'About '.$brand), 2);
    $statementCount = (int) filled($profile->vision) + (int) filled($profile->mission);
@endphp
<x-front-layout :company="$company" :preview-title="$preview ? 'About Us' : null">
    <x-slot:head>@vite('resources/css/about.css')</x-slot:head>

    <div class="about-editorial">
        @if($preview)
            <p class="about-preview"><strong>Saved profile preview.</strong> This view shows the last save and its public visibility settings. <a href="{{ route('corporate-profile.index') }}">Return to the editor</a></p>
        @endif
        <x-breadcrumb title="About Us" :links="[['label' => 'About Us']]" compact />

        <section class="about-hero about-dark" aria-labelledby="about-heading">
            <div class="about-shell">
                <p class="about-kicker"><span aria-hidden="true"></span>{{ $profile->hero_eyebrow ?: 'The story behind Gold-Cheers' }}</p>
                <h1 id="about-heading">
                    @if(count($heroHeading) > 1)
                        <span class="about-hero__lead">{{ $heroHeading[0] }}</span>
                        <span class="about-hero__emphasis">{{ $heroHeading[1] }}</span>
                    @else
                        {{ $heroHeading[0] }}
                    @endif
                </h1>
                <div class="about-hero__intro">
                    @if($profile->hero_description)
                        <p>{{ $profile->hero_description }}</p>
                    @else
                        <p>Explore our company, digital solutions and career opportunities.</p>
                    @endif
                    <a class="about-story" href="#company-story">Discover our story <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
                </div>
                <figure class="about-hero__figure">
                    @if($images['hero'])
                        <img src="{{ $images['hero'] }}" alt="{{ $profile->hero_image_alt }}" width="1536" height="660" fetchpriority="high">
                    @else
                        <img src="{{ asset('img/about/company-1536.webp') }}"
                            srcset="{{ asset('img/about/company-768.webp') }} 768w, {{ asset('img/about/company-1536.webp') }} 1536w"
                            sizes="(max-width: 1300px) 94vw, 1280px" alt="Digital@GC company signage" width="1536" height="835" fetchpriority="high">
                    @endif
                    <figcaption>{{ $company->company_name ?: $brand }}</figcaption>
                </figure>
            </div>
        </section>

        <section class="about-section-panel" id="company-story" aria-labelledby="company-story-heading">
            <div class="about-shell">
                <p class="about-kicker about-kicker--rule">Who we are</p>
                <div class="about-introduction">
                    <h2 id="company-story-heading">{{ $profile->introduction_heading ?: 'Get to know '.$brand }}</h2>
                    <div>
                        @if($company->company_name)
                            <p class="about-identity"><strong>{{ $company->company_name }}</strong>@if($brand !== $company->company_name)<span>{{ $brand }}</span>@endif</p>
                        @endif
                        @if(filled(trim(strip_tags($introduction))))
                            <div class="about-prose">{!! $introduction !!}</div>
                        @endif
                        <a class="about-text-link" href="{{ url('/services') }}">Discover our expertise <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                    </div>
                </div>
                @if($images['introduction'])
                    <img class="about-story-image" src="{{ $images['introduction'] }}" alt="{{ $profile->introduction_image_alt }}" width="1280" height="580" loading="lazy" decoding="async">
                @endif
            </div>
        </section>

        @if($statementCount)
            <section class="about-section-panel about-neutral" aria-labelledby="about-purpose">
                <div class="about-shell">
                    <p class="about-kicker">Our purpose</p>
                    <h2 id="about-purpose">A shared direction.<br>A meaningful impact.</h2>
                    <div class="about-purpose-grid{{ $statementCount === 1 ? ' about-single' : '' }}">
                        @if(filled($profile->vision))
                            <article class="about-purpose-card about-dark">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                                <h3>Our vision.</h3>
                                <p>{{ $profile->vision }}</p>
                            </article>
                        @endif
                        @if(filled($profile->mission))
                            <article class="about-purpose-card">
                                <i class="bi bi-bullseye" aria-hidden="true"></i>
                                <h3>Our mission.</h3>
                                <p>{{ $profile->mission }}</p>
                            </article>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        @if($values->isNotEmpty())
            <section class="about-section-panel" aria-labelledby="about-values">
                <div class="about-shell">
                    <p class="about-kicker">What guides us</p>
                    <h2 id="about-values">Our values define<br>how we move forward.</h2>
                    <ul class="about-values" role="list">
                        @foreach($values as $value)
                            <li>
                                <i class="{{ \App\Support\ServiceIcon::normalize($value['icon'] ?? null) ?? 'bi bi-diamond' }}" aria-hidden="true"></i>
                                <h3>{{ $value['title'] }}</h3>
                                <p>{{ $value['description'] }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        @if($milestones->isNotEmpty())
            <section class="about-section-panel about-dark" aria-labelledby="about-journey">
                <div class="about-shell">
                    <p class="about-kicker">Our journey</p>
                    <h2 id="about-journey">Every milestone.<br>A step forward.</h2>
                    <ol class="about-timeline" role="list">
                        @foreach($milestones as $milestone)
                            <li>
                                <time datetime="{{ $milestone['date'] }}">{{ \App\Services\Corporate\Media::dateLabel($milestone['date']) }}</time>
                                <div class="about-timeline__entry">
                                    <h3>{{ $milestone['title'] }}</h3>
                                    <p>{{ $milestone['description'] }}</p>
                                    @if($image = \App\Support\PublicImages::availableUrl($milestone['image_path'] ?? null))
                                        <img src="{{ $image }}" alt="{{ $milestone['image_alt'] ?? '' }}" width="360" height="216" loading="lazy" decoding="async">
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        @endif

        @include('frontend.about.credibility')

        @if($showVideo)
            <section class="about-section-panel" aria-labelledby="about-film">
                <div class="about-shell about-film">
                    <div>
                        <p class="about-kicker">Corporate media</p>
                        <h2 id="about-film">Watch our corporate film.</h2>
                        @if($profile->video_transcript)
                            <details class="about-transcript">
                                <summary>Read the transcript</summary>
                                <p>{{ $profile->video_transcript }}</p>
                            </details>
                        @endif
                    </div>
                    <video controls preload="none" playsinline width="1280" height="720" poster="{{ asset('img/about/company-768.webp') }}" aria-label="Gold-Cheers corporate film">
                        <source src="{{ asset(\App\Services\Corporate\Media::WEBM) }}" type="video/webm">
                        <source src="{{ asset(\App\Services\Corporate\Media::VIDEO) }}" type="video/mp4">
                        <track kind="captions" label="Malay captions" srclang="ms" src="{{ route('about.captions') }}" default>
                        Your browser does not support HTML video.
                    </video>
                </div>
            </section>
        @endif

        @if($people->isNotEmpty() || $images['team'])
            <section class="about-section-panel" aria-labelledby="about-people">
                <div class="about-shell">
                    <p class="about-kicker">The people behind our work</p>
                    <h2 id="about-people">Good technology starts with great people.</h2>
                    @if($images['team'])
                        <img class="about-story-image" src="{{ $images['team'] }}" alt="{{ $profile->team_image_alt }}" width="1280" height="565" loading="lazy" decoding="async">
                    @endif
                    @foreach(['Leadership' => $people->where('is_leadership', true), 'Meet our team' => $people->where('is_leadership', false)] as $title => $group)
                        @if($group->isNotEmpty())
                            <h3 class="about-people-title">{{ $title }}</h3>
                            @include('frontend.about.people', ['group' => $group])
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        <section class="about-section-panel about-neutral" aria-labelledby="about-careers">
            <div class="about-shell about-careers{{ $images['careers'] ? ' about-careers--image' : '' }}">
                @if($images['careers'])
                    <img src="{{ $images['careers'] }}" alt="{{ $profile->careers_image_alt }}" width="640" height="670" loading="lazy" decoding="async">
                @endif
                <div>
                    <p class="about-kicker">Build your future</p>
                    <h2 id="about-careers">Your potential.<br>Our possibilities.</h2>
                    <p>Explore careers and learn more about working with Gold-Cheers.</p>
                    <a class="about-button" href="{{ route('frontend.careers.index') }}">Explore Careers <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                </div>
            </div>
        </section>

        <section class="about-section-panel about-dark about-final" aria-labelledby="about-connect">
            <div class="about-shell">
                <p class="about-kicker">Let’s build what’s next</p>
                <h2 id="about-connect">Better possibilities begin together.</h2>
                <p>Connect with us and discover what we can achieve through technology and collaboration.</p>
                <div class="about-actions">
                    <a class="about-button about-button--light" href="{{ url('/contact-us') }}#contact">Start a Conversation <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                    <a class="about-button about-button--outline" href="{{ url('/software-solutions') }}">Explore Our Solutions</a>
                </div>
            </div>
        </section>
    </div>
</x-front-layout>
