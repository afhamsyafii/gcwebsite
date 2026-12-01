<x-front-layout>
    <x-slot:head>@vite('resources/css/recruitment.css')</x-slot:head>
    <div class="careers-public recruitment">
        <x-breadcrumb compact title="Careers" :links="[['label' => 'Careers']]" />

        <header class="career-hero">
            <div class="container">
                <p class="career-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Careers at Gold-Cheers</p>
                <div @class(['career-split', 'career-split--media' => $hero])>
                    <div class="career-hero__copy">
                        <h1>Build your future. Make an impact.</h1>
                        <p>Be part of a team that creates meaningful digital solutions for businesses and communities.</p>
                        <a class="career-button" href="#open-positions">Explore opportunities <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
                    </div>
                    @if($hero)
                        <img class="career-hero__photo" src="{{ $hero['url'] }}" alt="{{ $hero['alt'] }}" width="{{ $hero['width'] }}" height="{{ $hero['height'] }}" fetchpriority="high">
                    @endif
                </div>
                <p class="career-hero__signature">Technology. Collaboration. Progress.</p>
            </div>
        </header>

        <section class="container career-section" aria-labelledby="career-life">
            <p class="career-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Life at Gold-Cheers</p>
            <div @class(['career-split', 'career-split--media' => $culture])>
                <div>
                    <h2 id="career-life">Good technology starts with great people.</h2>
                    <p class="career-lede">Bring your ideas, develop your capabilities and contribute to meaningful technology projects.</p>
                    <a href="{{ route('about.index') }}">Get to know us <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                </div>
                @if($culture)
                    <img class="career-life__photo" src="{{ $culture['url'] }}" alt="{{ $culture['alt'] }}" width="{{ $culture['width'] }}" height="{{ $culture['height'] }}" loading="lazy" decoding="async">
                @endif
            </div>
            <ul class="career-values">
                <li><i class="bi bi-lightbulb" aria-hidden="true"></i><h3>Meaningful work</h3><p>Contribute to practical digital solutions.</p></li>
                <li><i class="bi bi-people" aria-hidden="true"></i><h3>Collaboration</h3><p>Work together across ideas and disciplines.</p></li>
                <li><i class="bi bi-graph-up-arrow" aria-hidden="true"></i><h3>Professional growth</h3><p>Develop your capabilities through technology projects.</p></li>
            </ul>
        </section>

        <section class="container career-section" id="open-positions" aria-labelledby="career-open-title">
            <p class="career-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Explore opportunities</p>
            <h2 id="career-open-title">Find your next opportunity.</h2>
            <p class="career-lede">Discover available roles and take the next step in your career.</p>
            <form method="get" class="career-filters" action="{{ route('frontend.careers.index') }}#open-positions" role="search" aria-label="Filter open positions">
                <div class="career-search">
                    <label class="visually-hidden" for="career-search">Search vacancies</label>
                    <input id="career-search" name="q" type="search" maxlength="120" value="{{ $filters['q'] ?? '' }}" placeholder="Search job title or description">
                </div>
                <div class="career-filter-options">
                    <div>
                        <label for="employment_type">Employment type</label>
                        <select id="employment_type" name="employment_type">
                            <option value="">All employment types</option>
                            @foreach($employmentTypes as $type)
                                <option value="{{ $type }}" @selected(($filters['employment_type'] ?? null) === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="work_type">Work arrangement</label>
                        <select id="work_type" name="work_type">
                            <option value="">All arrangements</option>
                            @foreach($workTypes as $type)
                                <option value="{{ $type }}" @selected(($filters['work_type'] ?? null) === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="career-filter-footer">
                    <p>{{ $jobs->total() }} {{ Str::plural('open position', $jobs->total()) }}@if(isset($filters['q'])) matching “{{ $filters['q'] }}”@endif</p>
                    <div class="career-filter-actions">
                        @if($filters !== [])<a href="{{ route('frontend.careers.index') }}#open-positions">Clear filters</a>@endif
                        <button class="career-button" type="submit">Find opportunities</button>
                    </div>
                </div>
            </form>

            <div class="career-vacancies">
                @forelse($jobs as $job)
                    @include('frontend.careers.card')
                @empty
                    <div class="career-empty">
                        @if($filters !== [])
                            <h3>No matching vacancies</h3>
                            <p>Try another keyword, choose different filters or clear your filters to view all vacancies.</p>
                        @else
                            <h3>No open vacancies right now</h3>
                            <p>Check back for new opportunities or <a href="{{ route('about.index') }}">learn more about Gold-Cheers</a>.</p>
                        @endif
                    </div>
                @endforelse
            </div>
            {{ $jobs->onEachSide(1)->links('frontend.careers.pagination') }}
        </section>

        <section class="container career-section" aria-labelledby="career-journey">
            <p class="career-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Your application journey</p>
            <h2 id="career-journey">Your next chapter starts here.</h2>
            <ol class="career-steps">
                <li><h3>Find a role</h3><p>Explore available positions and review the job requirements.</p></li>
                <li><h3>Submit your application</h3><p>Complete the application form and upload your resume.</p></li>
                <li><h3>Application review</h3><p>Our recruitment team reviews your submitted information.</p></li>
            </ol>
        </section>

        <div class="container career-section">
            <section class="career-closing" aria-labelledby="career-closing">
                <p class="career-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Your future with us</p>
                <h2 id="career-closing">Great ideas begin with great people.</h2>
                <p>Explore our company, discover what we do and find opportunities to contribute.</p>
                <div class="career-actions">
                    <a class="career-button" href="#open-positions">Explore vacancies <i class="bi bi-arrow-up" aria-hidden="true"></i></a>
                    <a class="career-button career-button--outline" href="{{ route('about.index') }}">Learn about Gold-Cheers <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                </div>
            </section>
        </div>
    </div>
</x-front-layout>
