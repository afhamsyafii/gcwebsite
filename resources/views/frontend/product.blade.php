<x-front-layout>
    <x-slot:head>
        @vite('resources/js/software-solutions.js')
    </x-slot:head>

    <div class="software-catalogue" data-software-catalogue>
        <div class="software-shell">
            <x-breadcrumb title="Software Solutions" :links="[['label' => 'Software Solutions']]" compact />

            <section class="software-hero" aria-labelledby="software-heading">
                <div class="software-hero__copy">
                    <p class="software-kicker">Our Digital Ecosystem</p>
                    <div>
                        <h1 id="software-heading">Smarter software. Better business.</h1>
                        <p class="software-hero__description">Discover our ecosystem of intelligent digital solutions designed to simplify operations, enhance productivity and empower businesses to grow with confidence.</p>
                        <a class="software-button software-button--light" href="#software-products">
                            Explore Solutions <i class="bi bi-arrow-down" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>

                <div class="software-orbit" aria-hidden="true">
                    <span class="software-orbit__ring"></span>
                    <span class="software-orbit__ring"></span>
                    <span class="software-orbit__ring"></span>
                    <span class="software-orbit__ring"></span>
                    <span class="software-orbit__node software-orbit__node--ai">AI</span>
                    <span class="software-orbit__node software-orbit__node--erp">ERP</span>
                    <span class="software-orbit__node software-orbit__node--hr">HR</span>
                    <span class="software-orbit__node software-orbit__node--lms">LMS</span>
                    <span class="software-orbit__node software-orbit__node--centre">GC</span>
                </div>
            </section>

            <section id="software-products" class="software-products" aria-labelledby="software-products-heading">
                <header class="software-products__heading">
                    <p class="software-kicker">Explore Our Products</p>
                    <h2 id="software-products-heading" tabindex="-1">Find the right solution for your business.</h2>
                </header>

                @if($products->isNotEmpty())
                    <div class="software-controls" data-software-controls hidden>
                        <div class="software-search-row">
                            <form class="software-search" role="search">
                                <label class="visually-hidden" for="software-search-input">Search software solutions</label>
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input id="software-search-input" type="search" placeholder="Search software solutions…" autocomplete="off" data-software-search>
                            </form>
                            <p class="software-count" role="status" data-software-count>{{ $products->count() }} {{ Str::plural('solution', $products->count()) }}</p>
                        </div>
                        <div class="software-filter-row">
                            <div class="software-filters" role="group" aria-label="Product categories">
                                <button type="button" aria-pressed="true" data-software-filter="">All Products</button>
                                @foreach($categories as $entry)
                                    <button type="button" aria-pressed="false" data-software-filter="{{ $entry['categoryKey'] }}">{{ $entry['category'] }}</button>
                                @endforeach
                            </div>
                            <button class="software-reset" type="button" data-software-reset hidden>Clear filters</button>
                        </div>
                    </div>
                @endif

                <div class="software-list">
                    @forelse($products as $entry)
                        @include('frontend.software.card', $entry)
                    @empty
                        <div class="software-empty">
                            <i class="bi bi-box-seam" aria-hidden="true"></i>
                            <h3>No software solutions are listed yet.</h3>
                            <p>Contact our team to discuss what you need.</p>
                            <a class="software-button" href="{{ url('/contact-us') }}#contact">Enquire Now <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        </div>
                    @endforelse
                </div>

                @if($products->isNotEmpty())
                    <div class="software-empty" data-software-empty hidden>
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <h3>No solutions match your search.</h3>
                        <p>Try a different term or clear your search and category filter.</p>
                        <button class="software-button" type="button" data-software-reset>Clear filters</button>
                    </div>
                @endif
            </section>

            <section class="software-consult" aria-labelledby="software-consult-heading">
                <p class="software-kicker">Let’s Find Your Solution</p>
                <h2 id="software-consult-heading">Not sure which software is right for you?</h2>
                <p>Speak with our team to discover solutions tailored to your business requirements.</p>
                <a class="software-button software-button--light" href="{{ url('/contact-us') }}#contact">
                    Contact Our Team <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </section>
        </div>
    </div>
</x-front-layout>
