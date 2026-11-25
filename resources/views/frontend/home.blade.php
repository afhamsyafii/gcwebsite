<x-front-layout>
@php
          $partners = \App\Models\Partner::select('partner_name', 'file_path')
                      ->get();
          $awards = \App\Models\Accomplishment::select('accomplishment_name', 'file_path')
                      ->get();
        @endphp
  @php
    $heroBackground = 'video'; // 'video' or 'image'
    $heroImage = asset('img/cosmic_portal_4K_UHD_3840x2160.png');
    $heroVideo = asset('videos/hero-background1.mp4');
@endphp

<section class="hero2"
    >

    {{-- Background Video --}}
    @if ($heroBackground === 'video')
        <video
            class="hero-background-video"
            autoplay
            muted
            loop
            playsinline
            preload="metadata"
            poster="{{ $heroImage }}"
            aria-hidden="true"
            disablepictureinpicture>
            <source src="{{ $heroVideo }}" type="video/mp4">
        </video>
    @endif

    {{-- Background Overlay --}}
    <div class="overlay" aria-hidden="true"></div>

    <div class="container content-grid">

        {{-- Hero Main Content --}}
        <div class="content-left">

            <div class="hero-highlight">
                <p>
                    <i class="bi bi-play"></i>
                    Innovation . Technology . Solutions
                </p>
            </div>

            <div class="hero-title">
                <h1>Your Ideas Deserve a Better Reality.</h1>
            </div>

            <p class="hero-desc">
                We design and deliver intelligent digital
                systems that simplify operations, enhance
                compliance, and empower organizations
                to grow with confidence.
            </p>

            <div class="hero-button">
                <a href="/contact-us" class="btn btn-primary">
                    Start a conversation
                    <i class="bi bi-arrow-right"></i>
                </a>

                <a href="#our-approach" class="hero-discover">
                    Discover our approach
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>

        </div>

        {{-- Partners and Recognition --}}
        @if ($partners->isNotEmpty() || $awards->isNotEmpty())

            <div class="hero-trust">

                {{-- Business Partners --}}
                @if ($partners->isNotEmpty())
                    <div class="hero-partners">

                        <p class="trusted-label">
                            Growing Together Through Collaboration
                        </p>

                        <div class="trusted-logos swiper trusted-swiper">
                            <div class="swiper-wrapper">

                                @foreach ($partners as $partner)
                                    <div class="swiper-slide">
                                        <img
                                            src="{{ asset('storage/' . $partner->file_path) }}"
                                            class="trusted-logo"
                                            alt="{{ $partner->partner_name }}"
                                            loading="lazy">
                                    </div>
                                @endforeach

                            </div>
                        </div>

                    </div>
                @endif

                {{-- Awards and Recognition --}}
                @if ($awards->isNotEmpty())
                    <div class="hero-recognition"
                         aria-label="Company recognition">

                        <p class="trusted-label">
                            Recognised for Excellence and Innovation
                        </p>

                        <div class="award-logos swiper award-swiper">
                            <div class="swiper-wrapper">

                                @foreach ($awards as $award)
                                    <div class="swiper-slide">
                                        <img
                                            src="{{ asset('storage/' . $award->file_path) }}"
                                            class="trusted-logo"
                                            alt="{{ $award->accomplishment_name }}"
                                            loading="lazy">
                                    </div>
                                @endforeach

                            </div>
                        </div>

                    </div>
                @endif

            </div>

        @endif

    </div>

</section>

  <section class="home-approach" id="our-approach">
    <div class="container">
      <div class="approach-heading">
        <p class="eyebrow"><i class="bi bi-diamond-fill"></i> THE WAY FORWARD</p>
        <h2 class="approach-title">From first idea to <br>everyday impact.</h2>
        <a class="text-link" href="/services">Let's explore your next step<i class="bi bi-arrow-right"></i></a>
      </div>
      <ol class="approach-steps">
        @foreach ([['Understand', 'Start with your goals, your people, and the challenges that matter to your business.'], ['Create', 'Shape practical digital solutions that connect your systems and simplify the way you work.'], ['Move forward', 'Put your solution into action, support your team, and keep improving as your needs evolve.']] as [$step, $description])
          <li><span class="step-number" aria-hidden="true">0{{ $loop->iteration }}</span><h3>{{ $step }}</h3><p>{{ $description }}</p></li>
        @endforeach
      </ol>
    </div>
  </section>


  
<section id="services" class="services-section">
    <div class="container">

        <!-- Section Header -->
        <div class="section-header">
            <div class="sh-grid">

                <div class="sh-left">
                    <div class="sh-highlight">
                        <p>
                            <i class="bi bi-diamond-fill"></i> Our Services
                        </p>
                    </div>

                    <div class="sh-title">
                        <h2>Comprehensive IT Services for Modern Businesses.</h2>
                    </div>
                </div>

                <div class="sh-description">
                    <p>
                        From strategy to execution, we deliver scalable
                        digital solutions that accelerate growth,
                        efficiency, and compliance.
                    </p>
                </div>

            </div>
        </div>

        @php
            $services = \App\Models\Service::select(
                'id',
                'file_path',
                'service_title',
                'service_desc',
                'service_slug'
            )
            ->orderBy('id')
            ->take(3)
            ->get();

            $bentoLayouts = [
                'bento-featured',
                'bento-secondary',
                'bento-compact'
            ];
        @endphp

        <!-- Bento Grid -->
        <div class="services-bento-grid">

            @foreach ($services as $index => $service)

                <a href="{{ url('/services/' . $service->service_slug) }}"
                   class="service-bento-card {{ $bentoLayouts[$index] }}">

                    <!-- Card Header -->
                    <div class="bento-card-header">

                        <span class="bento-label">
                            {{ sprintf('%02d', $index + 1) }}
                            / Our Expertise
                        </span>

                        <span class="bento-arrow" aria-hidden="true">
                            <i class="bi bi-arrow-up-right"></i>
                        </span>

                    </div>

                    <!-- Service Image -->
                    <div class="bento-image">

                        <img
                            src="{{ $service->file_path
                                ? asset('storage/' . $service->file_path)
                                : asset('img/photo-1451187580459-43490279c0fa.jpg') }}"
                            alt=""
                            loading="lazy"
                            decoding="async"
                        >

                    </div>

                    <!-- Service Content -->
                    <div class="bento-content">

                        <h3>{{ $service->service_title }}</h3>

                        <p>
                            {{ \Illuminate\Support\Str::limit(
                                html_entity_decode(
                                    strip_tags($service->service_desc ?? ''),
                                    ENT_QUOTES | ENT_HTML5,
                                    'UTF-8'
                                ),
                                $index === 0 ? 200 : 120,
                                '...'
                            ) }}
                        </p>

                        <span class="bento-link">
                            Explore service
                            <i class="bi bi-arrow-right"></i>
                        </span>

                    </div>

                </a>

            @endforeach

            <!-- More Services Card -->
            <a href="{{ url('/services') }}"
               class="service-bento-card bento-more">

                <div class="bento-more-content">

                    <div class="bento-card-header">
                        <span class="bento-label">
                            {{ sprintf('%02d', $services->count() + 1) }}
                            / Explore More
                        </span>
                    </div>

                    <div class="bento-content">

                        <h3>Technology beyond development.</h3>

                        <p>
                            We also provide IT consulting, cloud infrastructure,
                            system integration, and digital transformation
                            solutions to support business growth.
                        </p>

                        <span class="bento-link">
                            View all services
                            <i class="bi bi-arrow-right"></i>
                        </span>

                    </div>

                </div>

                <div class="bento-image">
                    <img
                        src="{{ asset('img/photo-1451187580459-43490279c0fa.jpg') }}"
                        alt=""
                        loading="lazy"
                        decoding="async"
                    >
                </div>

                <span class="bento-arrow" aria-hidden="true">
                    <i class="bi bi-arrow-up-right"></i>
                </span>

            </a>

        </div>

    </div>
</section>


<section class="working-process">
    <div class="container">
        <!-- Section Header -->
        <div class="section-header ">
          <div class="sh-title justify-items-center">
            <h2>A Simple, Transparent Process Designed to Get You The Idea</h2>
          </div>
        </div>

      <div class="process-content">
        <!-- CARD 01 -->
        <div class="process-card">
          <img src="{{ asset('img/planning.png') }}" alt="">
          <div class="content">
            <h3>Assessment & Planning</h3>
            <p>
              Evaluate IT systems, infrastructure, processes, and capabilities to identify strengths, weakness, inefficiencies.
            </p>
          </div>
        </div>
        

        <!-- CARD 02 -->
        <div class="process-card">
          <img src="{{ asset('img/architecture.png') }}" alt="">
          <div class="content">
            <h3>Design & Architecture</h3>
            <p>
              Define the desired future state of IT systems, infrastructure, and operations aligned with business objectives.
            </p>
          </div>
        </div>

        <!-- CARD 03 -->
        <div class="process-card">
          <img src="{{ asset('img/execution.png') }}" alt="">
          <div class="content">
            <h3>Implementation & Execution</h3>
            <p>
              Adopt agile methodologies with iterative and incremental delivery to ensure flexibility.
            </p>
          </div>
        </div>

        <!-- CARD 04 -->
        <div class="process-card">
          <img src="{{ asset('img/optimize.png') }}" alt="">
          <div class="content">
            <h3>Monitoring & Optimization</h3>
            <p>
              Define KPIs and metrics to track progress and impact of IT transformation initiatives.
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>

  


  @php
    $str = Illuminate\Support\Str::class;
    // Get the footer menu
    $product = \App\Models\Product::with('features')
                  ->select('product_name', 'product_type', 'product_desc', 'id', 'product_url', 'file_path', 'status')
                  ->take(4) 
                  ->get();
            
  @endphp

  
<section id="products" class="product-section dark-bg">
    <div class="container">

        <!-- Section Header -->
        <div class="section-header">
            <div class="sh-grid">

                <div class="sh-left">
                    <div class="sh-highlight">
                        <p>
                            <i class="bi bi-diamond-fill"></i>
                            Our Products
                        </p>
                    </div>

                    <div class="sh-title">
                        <h2>
                            Enterprise-ready solutions to
                            transform your business.
                        </h2>
                    </div>
                </div>

                <div class="sh-description">
                    <p>
                        Empowering businesses with intelligent,
                        scalable and SME-friendly digital solutions
                        that simplify operations and accelerate growth.
                    </p>
                </div>

            </div>
        </div>

        @php
            $products = collect($product ?? [])->values();
        @endphp

        <!-- Product Bento Grid -->
        <div class="product-bento-grid">

            @foreach ($products as $index => $item)

                @php
                    $isFeatured = $loop->first;

                    $features = $item->features;

                    $featureLimit = $isFeatured ? 6 : 4;

                    $description = \Illuminate\Support\Str::limit(
                        html_entity_decode(
                            strip_tags($item->product_desc ?? ''),
                            ENT_QUOTES | ENT_HTML5,
                            'UTF-8'
                        ),
                        $isFeatured ? 240 : 150,
                        '...'
                    );

                    $productUrl = trim($item->product_url ?? '');

                    $isExternal = filter_var(
                        $productUrl,
                        FILTER_VALIDATE_URL
                    ) && in_array(
                        strtolower(parse_url($productUrl, PHP_URL_SCHEME) ?? ''),
                        ['http', 'https'],
                        true
                    );

                    $productUrl = $isExternal
                        ? $productUrl
                        : url('/software-solutions');
                @endphp

                <article class="product-bento-card
                    {{ $isFeatured ? 'product-bento-featured' : 'product-bento-standard' }}">

                    <!-- Product Information -->
                    <div class="pb-content">

                        <div class="pb-header">

                            <span class="pb-category">
                                {{ sprintf('%02d', $index + 1) }}
                                /
                                {{ $item->product_type }}
                            </span>

                            <a href="{{ $productUrl }}"
                               class="pb-arrow"
                               aria-label="Explore {{ $item->product_name }}"
                               @if ($isExternal)
                                   target="_blank"
                                   rel="noopener noreferrer"
                               @endif
                            >
                                <i class="bi bi-arrow-up-right"
                                   aria-hidden="true"></i>
                            </a>

                        </div>

                        <!-- Product Title -->
                        <div class="pb-heading">

                            <h3>{{ $item->product_name }}</h3>

                            <p>{{ $description }}</p>

                        </div>

                        <!-- Product Features -->
                        @if ($features->isNotEmpty())

                            <div class="pb-features">

                                @foreach ($features->take($featureLimit) as $feature)

                                    <span class="pb-feature">
                                        <i class="bi bi-check2"
                                           aria-hidden="true"></i>

                                        {{ $feature->feature_title }}
                                    </span>

                                @endforeach

                                @if ($features->count() > $featureLimit)

                                    <span class="pb-feature pb-feature-more">
                                        +{{ $features->count() - $featureLimit }} More
                                    </span>

                                @endif

                            </div>

                        @endif

                        <!-- Product Link -->
                        <div class="pb-actions">

                            <a href="{{ $productUrl }}"
                               class="pb-link"
                               @if ($isExternal)
                                   target="_blank"
                                   rel="noopener noreferrer"
                               @endif
                            >
                                Explore Product
                                <i class="bi bi-arrow-right"
                                   aria-hidden="true"></i>
                            </a>

                        </div>

                    </div>

                    <!-- Product Visual -->
                    <div class="pb-visual">

                        <div class="pb-orbit pb-orbit-one"></div>
                        <div class="pb-orbit pb-orbit-two"></div>
                        <div class="pb-orbit pb-orbit-three"></div>

                        <div class="pb-logo">

                            @if ($item->file_path)

                                <img
                                    src="{{ asset('storage/' . $item->file_path) }}"
                                    alt="{{ $item->product_name }} logo"
                                    loading="lazy"
                                    decoding="async"
                                >

                            @else

                                <i class="bi bi-grid-fill"
                                   aria-hidden="true"></i>

                            @endif

                        </div>

                        <span class="pb-visual-name">
                            {{ $item->product_name }}
                        </span>

                    </div>

                </article>

            @endforeach

            <!-- Explore All Products -->
            <div class="product-bento-explore">

                <div class="pb-explore-content">

                    <span class="pb-explore-label">
                        DISCOVER OUR ECOSYSTEM
                    </span>

                    <h3>
                        More possibilities.
                        One digital ecosystem.
                    </h3>

                    <p>
                        Discover our growing portfolio of intelligent
                        digital solutions built around your business needs.
                    </p>

                </div>

                <a href="{{ url('/software-solutions') }}"
                   class="pb-explore-btn">

                    All Products

                    <i class="bi bi-arrow-up-right"
                       aria-hidden="true"></i>

                </a>

            </div>

        </div>

    </div>
</section>


  
<section id="trust-security" class="trust-section">
    <div class="container">

        <!-- Section Header -->
        <div class="section-header">
            <div class="sh-grid">

                <div class="sh-left">
                    <div class="sh-highlight">
                        <p>
                            <i class="bi bi-diamond-fill"></i>
                            Trust & Security
                        </p>
                    </div>

                    <div class="sh-title">
                        <h2>
                            Built on trust.
                            Engineered for confidence.
                        </h2>
                    </div>
                </div>

                <div class="sh-description">
                    <p>
                        We believe reliable technology begins
                        with responsible innovation, security
                        and long-term partnerships.
                    </p>
                </div>

            </div>
        </div>

        @php
            $trustPillars = [
                [
                    'icon' => 'bi-lock',
                    'title' => 'Data Protection & Privacy',
                    'description' => 'Responsible handling and protection of sensitive business information through appropriate security practices.'
                ],
                [
                    'icon' => 'bi-shield-check',
                    'title' => 'Secure System Development',
                    'description' => 'Integrating security considerations throughout the software development lifecycle, from design to deployment.'
                ],
                [
                    'icon' => 'bi-file-earmark-check',
                    'title' => 'Compliance & Governance',
                    'description' => 'Supporting organisations in navigating applicable regulatory requirements and business standards.'
                ],
                [
                    'icon' => 'bi-hdd-network',
                    'title' => 'Reliability & Continuity',
                    'description' => 'Designing scalable, maintainable digital systems that support dependable business operations.'
                ],
            ];

            $institutions = \App\Models\Institution::select(
                'institution_name',
                'file_path'
            )
            ->whereNotNull('file_path')
            ->get();

            $trustPartners = \App\Models\Partner::select(
                'partner_name',
                'file_path'
            )
            ->whereNotNull('file_path')
            ->get();

            // Populate with verified corporate statistics only.
            $trustStats = [
                [
                    'value' => '2k+',
                    'label' => 'Clients Served',
                ],
                [
                    'value' => '500+',
                    'label' => 'Projects Delivered',
                ],
                [
                    'value' => '15+',
                    'label' => 'Years of Experience',
                ],
                [
                    'value' => '24/7',
                    'label' => 'Customer Support',
                ],
            ];
        @endphp


        <!-- Main Security Showcase -->
        <div class="ts-showcase">

            <!-- Security Visual -->
            <div class="ts-security-panel">

                <div class="ts-security-visual" aria-hidden="true">

                    <div class="ts-visual-grid"></div>

                    <div class="ts-orbit ts-orbit-one"></div>
                    <div class="ts-orbit ts-orbit-two"></div>
                    <div class="ts-orbit ts-orbit-three"></div>

                    <div class="ts-shield">
                        <i class="bi bi-shield-check"></i>
                    </div>

                    <div class="ts-visual-caption">
                        SECURITY BY DESIGN
                    </div>

                </div>

                <div class="ts-security-content">

                    <span class="ts-eyebrow">
                        Our Security Commitment
                    </span>

                    <h3>
                        Security is not an afterthought.
                    </h3>

                    <p>
                        Our approach places security, reliability
                        and responsible data management at the
                        heart of digital development.
                    </p>

                    <div class="ts-security-footer">

                        <i class="bi bi-shield-check"
                           aria-hidden="true"></i>

                        <span>
                            Designed with security in mind.
                        </span>

                    </div>

                </div>

            </div>


            <!-- Trust & Security Pillars -->
            <div class="ts-pillars">

                @foreach ($trustPillars as $index => $pillar)

                    <div class="ts-pillar">

                        <div class="ts-pillar-icon">
                            <i class="bi {{ $pillar['icon'] }}"
                               aria-hidden="true"></i>
                        </div>

                        <div class="ts-pillar-content">

                            <h3>{{ $pillar['title'] }}</h3>

                            <p>{{ $pillar['description'] }}</p>

                        </div>

                        <span class="ts-pillar-number"
                              aria-hidden="true">
                            {{ sprintf('%02d', $index + 1) }}
                        </span>

                    </div>

                @endforeach

            </div>

        </div>


        <!-- Corporate Statistics -->
        @if (!empty($trustStats))

            <div class="ts-statistics">

                <span class="ts-statistics-label">
                    Experience. Expertise. Commitment.
                </span>

                <div class="ts-statistics-grid">

                    @foreach ($trustStats as $stat)

                        <div class="ts-statistic">

                            <h3>{{ $stat['value'] }}</h3>

                            <p>{{ $stat['label'] }}</p>

                        </div>

                    @endforeach

                </div>

            </div>

        @endif

        <!-- Security Badge -->
      <div class="security-badge">
        <p><i class="bi bi-shield-check"></i> <strong>Your business. Your Data. Our commitment.</strong> Technology delivered with integrity, responsibility and confidence</p>
        
      </div>

        <!-- Corporate Partnerships -->
        @if ($institutions->isNotEmpty() || $trustPartners->isNotEmpty())

            <div class="ts-partnerships">

                <!-- Partnership Section Header -->
                <div class="section-header">

                    <div class="sh-grid">
                      <div class="sh-left">
                        <div class="sh-highlight">
                          <p>
                            <i class="bi bi-diamond-fill"></i>
                            Stronger Through Collaboration
                          </p>
                        </div>

                        <div class="sh-title">
                          <h2>
                              Trusted relationships.
                              Shared ambitions.
                          </h2>
                        </div>
                    </div>

                    <div class="sh-description">
                      <p>
                          Working alongside industry and educational
                          partners to advance digital capabilities,
                          innovation and sustainable growth.
                      </p>
                    </div>

                </div>

                 

                @php
                    $partnerGroups = [
                        [
                            'title' => 'Education Partners',
                            'icon' => 'bi-mortarboard',
                            'items' => $institutions,
                            'name_field' => 'institution_name',
                        ],
                        [
                            'title' => 'Business Partners',
                            'icon' => 'bi-people',
                            'items' => $trustPartners,
                            'name_field' => 'partner_name',
                        ],
                    ];
                @endphp

                <div class="ts-partners-grid">

                    @foreach ($partnerGroups as $group)

                        @if ($group['items']->isNotEmpty())

                            <div class="ts-partner-group">

                                <!-- Group Header -->
                                <div class="ts-partner-header">

                                    <div class="ts-partner-heading">

                                        <i class="bi {{ $group['icon'] }}"
                                          aria-hidden="true"></i>

                                        <h4>{{ $group['title'] }}</h4>

                                    </div>

                                    <!-- Swiper Navigation -->
                                    <div class="ts-swiper-navigation">

                                        <button
                                            type="button"
                                            class="ts-swiper-prev"
                                            aria-label="Previous {{ $group['title'] }}"
                                        >
                                            <i class="bi bi-chevron-left"
                                              aria-hidden="true"></i>
                                        </button>

                                        <button
                                            type="button"
                                            class="ts-swiper-next"
                                            aria-label="Next {{ $group['title'] }}"
                                        >
                                            <i class="bi bi-chevron-right"
                                              aria-hidden="true"></i>
                                        </button>

                                    </div>

                                </div>

                                <!-- Partner Swiper -->
                                <div class="ts-partner-swiper swiper">

                                    <div class="swiper-wrapper">

                                        @foreach ($group['items'] as $item)

                                            <div class="swiper-slide">

                                                <div class="ts-logo">

                                                    <img
                                                        src="{{ asset('storage/' . $item->file_path) }}"
                                                        alt="{{ $item->{$group['name_field']} }}"
                                                        title="{{ $item->{$group['name_field']} }}"
                                                        loading="lazy"
                                                        decoding="async"
                                                    >

                                                </div>

                                            </div>

                                        @endforeach

                                    </div>

                                </div>

                            </div>

                        @endif

                    @endforeach

                </div>

            </div>

        @endif


       

    </div>
</section>




  @php
      $str = Illuminate\Support\Str::class;

      // Get latest published insights
      $latestInsights = \App\Models\Insight::with('category')
                          ->where('status', 'published')
                          ->select('created_at', 'slug', 'uuid', 'author', 'title', 'id', 'content', 'featured_image', 'category_id')
                          ->latest('created_at')
                          ->take(4)
                          ->get();

      $insightCategories = \App\Models\InsightCategory::with('insights')->get();

      $featuredInsight = $latestInsights->slice(0, 1);
      $secondaryInsights = $latestInsights->slice(1, 3);
  @endphp



  
@php
    $latestInsights = \App\Models\Insight::with('category')
        ->where('status', 'published')
        ->select(
            'id',
            'created_at',
            'slug',
            'author',
            'title',
            'content',
            'featured_image',
            'category_id'
        )
        ->latest('created_at')
        ->orderByDesc('id')
        ->take(4)
        ->get();

    $featuredInsight = $latestInsights->first();

    $secondaryInsights = $latestInsights
        ->skip(1)
        ->values();
@endphp


<section id="insights" class="blog-section">

    <div class="container">

        <!-- Section Header -->
        <div class="section-header">

            <div class="sh-grid">

                <div class="sh-left">

                    <div class="sh-highlight">
                        <p>
                            <i class="bi bi-diamond-fill"></i>
                            Latest Insights
                        </p>
                    </div>

                    <div class="sh-title">
                        <h2>
                            Perspectives that move
                            businesses forward.
                        </h2>
                    </div>

                </div>

                <div class="sh-description">

                    <p>
                        Discover the latest technology insights,
                        industry developments and stories shaping
                        the future of digital business.
                    </p>

                </div>

            </div>

        </div>


        @if ($featuredInsight)

            <!-- Editorial Layout -->
            <div class="in-editorial-grid
                {{ $secondaryInsights->isEmpty() ? 'in-single' : '' }}">

                <!-- Featured Insight -->
                <article class="in-featured">

                    <a href="{{ route('insights.show', $featuredInsight->slug) }}"
                       class="in-featured-link">

                        <!-- Featured Image -->
                        <div class="in-featured-image">

                            @if ($featuredInsight->featured_image)

                                <img
                                    src="{{ asset('storage/' . $featuredInsight->featured_image) }}"
                                    alt=""
                                    loading="lazy"
                                    decoding="async"
                                >

                            @else

                                <div class="in-image-placeholder">
                                    <i class="bi bi-newspaper"
                                       aria-hidden="true"></i>
                                </div>

                            @endif

                            <span class="in-featured-label">

                                <i class="bi bi-stars"
                                   aria-hidden="true"></i>

                                Featured Insight

                            </span>

                        </div>


                        <!-- Featured Article Content -->
                        <div class="in-featured-content">

                            <div class="in-meta">

                                <span class="in-category">
                                    {{ $featuredInsight->category->category_name ?? 'Insights' }}
                                </span>

                                <span class="in-meta-dot"
                                      aria-hidden="true"></span>

                                <time datetime="{{ $featuredInsight->created_at->toDateString() }}">

                                    {{ $featuredInsight->created_at->format('d M Y') }}

                                </time>

                            </div>


                            <!-- Article Title -->
                            <h3>
                                {{ $featuredInsight->title }}
                            </h3>


                            <!-- Article Description -->
                            <p class="in-excerpt">

                                {{ \Illuminate\Support\Str::limit(
                                    \Illuminate\Support\Str::squish(
                                        html_entity_decode(
                                            strip_tags($featuredInsight->content ?? ''),
                                            ENT_QUOTES | ENT_HTML5,
                                            'UTF-8'
                                        )
                                    ),
                                    180,
                                    '...'
                                ) }}

                            </p>


                            <!-- Article Footer -->
                            <div class="in-featured-footer">

                                <div class="in-author">

                                    <i class="bi bi-person-circle"
                                       aria-hidden="true"></i>

                                    <span>
                                        {{ $featuredInsight->author ?: 'Gold-Cheers' }}
                                    </span>

                                </div>

                                <span class="in-read-link">

                                    Read Article

                                    <span class="in-arrow">
                                        <i class="bi bi-arrow-up-right"
                                           aria-hidden="true"></i>
                                    </span>

                                </span>

                            </div>

                        </div>

                    </a>

                </article>


                <!-- Secondary Insights -->
                @if ($secondaryInsights->isNotEmpty())

                    <div class="in-secondary-list">

                        @foreach ($secondaryInsights as $insight)

                            <article class="in-secondary">

                                <a href="{{ route('insights.show', $insight->slug) }}"
                                   class="in-secondary-link">

                                    <!-- Article Image -->
                                    <div class="in-secondary-image">

                                        @if ($insight->featured_image)

                                            <img
                                                src="{{ asset('storage/' . $insight->featured_image) }}"
                                                alt=""
                                                loading="lazy"
                                                decoding="async"
                                            >

                                        @else

                                            <div class="in-image-placeholder">

                                                <i class="bi bi-newspaper"
                                                   aria-hidden="true"></i>

                                            </div>

                                        @endif

                                    </div>


                                    <!-- Article Content -->
                                    <div class="in-secondary-content">

                                        <span class="in-category">

                                            {{ $insight->category->category_name ?? 'Insights' }}

                                        </span>

                                        <h3>
                                            {{ $insight->title }}
                                        </h3>

                                        <p class="in-secondary-excerpt">

                                            {{ \Illuminate\Support\Str::limit(
                                                \Illuminate\Support\Str::squish(
                                                    html_entity_decode(
                                                        strip_tags($insight->content ?? ''),
                                                        ENT_QUOTES | ENT_HTML5,
                                                        'UTF-8'
                                                    )
                                                ),
                                                90,
                                                '...'
                                            ) }}

                                        </p>


                                        <div class="in-secondary-footer">

                                            <time datetime="{{ $insight->created_at->toDateString() }}">

                                                {{ $insight->created_at->format('d M Y') }}

                                            </time>

                                            <span class="in-arrow">

                                                <i class="bi bi-arrow-up-right"
                                                   aria-hidden="true"></i>

                                            </span>

                                        </div>

                                    </div>

                                </a>

                            </article>

                        @endforeach

                    </div>

                @endif

            </div>

        @else

            <div class="in-empty">

                <i class="bi bi-journal-text"
                   aria-hidden="true"></i>

                <h3>New insights coming soon.</h3>

                <p>
                    Stay tuned for our latest technology
                    insights and company updates.
                </p>

            </div>

        @endif


        <!-- Section Footer -->
        <div class="in-section-footer">

            <div class="in-footer-text">

                <span>Stay informed. Stay ahead.</span>

                <p>
                    Explore more stories, ideas and industry perspectives.
                </p>

            </div>

            <a href="{{ route('frontend.insights.index') }}"
               class="in-view-all">

                View All Insights

                <i class="bi bi-arrow-up-right"
                   aria-hidden="true"></i>

            </a>

        </div>

    </div>

</section>



  <section class="cta">
    <div class="container">
      <div class="cta-section">
        <!-- Animated background elements -->
        <div class="cta-bg-elements">
          <span class="cta-circle circle-1"></span>
          <span class="cta-circle circle-2"></span>
          <span class="cta-circle circle-3"></span>
        </div>
        <div class="cta-content">
          <span class="cta-label"><i class="bi bi-lightning-charge-fill"></i> Ready to Start?</span>
          <h3>Let's Create Something Amazing Together</h3>
          <p>Bring your ideas to life with cutting-edge technology and creative solution.</p>
          <div class="cta-buttons">
            <a href="/contact-us" class="btn-cta-primary">Launch Your Project ></i></a>
            <a href="/services" class="btn-cta-secondary"><i class="bi bi-cursor"></i> Explore Services</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <script>
    document.querySelectorAll('.card').forEach(card => {
    card.addEventListener('mouseenter', () => {
      card.style.borderColor = '#22d3ee';
    });

    card.addEventListener('mouseleave', () => {
      card.style.borderColor = '#1f2a44';
    });
  });

  const tabs = document.querySelectorAll('.tab-btn');
  const contents = document.querySelectorAll('.tab-content');

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {

      tabs.forEach(btn => btn.classList.remove('active'));
      contents.forEach(content => content.classList.remove('active'));

      tab.classList.add('active');
      document.getElementById(tab.dataset.tab).classList.add('active');

    });
  });
  </script>


  


  



</x-front-layout>