<x-front-layout>
@php
          $partners = \App\Models\Partner::select('partner_name', 'file_path')
                      ->get();
          $awards = \App\Models\Accomplishment::select('accomplishment_name', 'file_path')
                      ->get();
        @endphp
  <section class="hero2">
    <div class="overlay"></div>
      <div class="container content-grid">
        <div class="content-left">
          <div class="hero-highlight">
            <p><i class="bi bi-play"></i> Innovation . Technology . Solutions</p>
          </div>
          <div class="hero-title">
            <h1>Your Ideas Deserve a Better Reality.</h1>
           
          </div>
          <p class="hero-desc">
            We design and deliver intelligent digital systems that simplify operations, enhace compliance, and empower organizations to grow with confidence.
          </p>
          <div class="hero-button">
            <a href="/contact-us" class="btn btn-primary">Start a conversation <i class="bi bi-arrow-right"></i></a>
            <a href="#our-approach" class="hero-discover">Discover our approach <i class="bi bi-arrow-right" ></i></a>
          </div>
        </div>
        <div class="content-right">
         
        </div>

        
        

        <div class="hero-trust">
          @if ($partners->isNotEmpty())
            <div class="hero-partners">
              <p class="trusted-label">
                Growing Together Through Collaboration
                <span></span>
              </p>
              <div class="trusted-logos swiper trusted-swiper">
                <div class="swiper-wrapper">
                  @foreach ($partners as $partner)
                    <div class="swiper-slide">
                      <img
                        src="{{ asset('storage/' . $partner->file_path) }}" class="trusted-logo" alt="{{ $partner->partner_name }}"
                        loading="lazy">
                    </div>
                  @endforeach
                </div>
              </div>
            </div>
          @endif
          @if ($awards->isNotEmpty())
            <div class="hero-recognition" aria-label="Company recognition">
              <p class="trusted-label">
                Recognised for Excellence and Innovation
                <span></span>
              </p>
              <div class="award-logos swiper award-swiper">
                <div class="swiper-wrapper">
                  @foreach ($awards as $award)
                    <div class="swiper-slide">
                      <img
                        src="{{ asset('storage/' . $award->file_path) }}" class="trusted-logo" alt="{{ $award->accomplishment_name }}"
                        loading="lazy">
                    </div>
                  @endforeach
                </div>
              </div>
            </div>
          @endif
        </div>
      </div>
  </section>

  <section class="home-approach" id="our-approach">
    <div class="container">
      <div class="approach-heading">
        <p class="eyebrow">THE WAY FORWARD</p>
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
              <p><i class="bi bi-diamond-fill"></i> Our Services</p>
            </div>

            <div class="sh-title">
              <h2>Comprehensive IT Services for Modern Businesses</h2>
            </div>
          </div>

          <div class="sh-description">
            <p>
              From strategy to execution, we deliver scalable digital solutions
              that accelerate growth, efficiency, and compliance.
            </p>
          </div>   
        </div>     
      </div>

      @php
        $str = Illuminate\Support\Str::class;
        // Get the footer menu
        $serviceItem = \App\Models\Service::select('file_path', 'service_title', 'service_desc', 'service_icon', 'id')
                       ->take(3) 
                       ->get();
      @endphp

      
      <div class="tabs">
        @foreach ( $serviceItem as $index => $serviceItem )
          <div class="tab-btn {{ $index === 0 ? 'active' : '' }}"
            data-tab="{{ $serviceItem->id }}">
            {{ $serviceItem->service_title }}
          </div>
        @endforeach
        <div class="tab-btn" data-tab="tab4">More Services</div>
      </div>

      @php
        $str = Illuminate\Support\Str::class;
        // Get the footer menu
        $serviceItem = \App\Models\Service::select('file_path', 'service_title', 'service_desc', 'service_icon', 'id', 'service_slug')
                       ->take(3)  
                       ->get();
      @endphp

      @foreach ( $serviceItem as $index => $serviceItem )
        <div class="tab-content {{ $index === 0 ? 'active' : '' }}" id="{{ $serviceItem->id }}">
          <div class="content-wrapper">
            <img src="{{ asset('storage/' . $serviceItem->file_path )  }}" alt="{{ $serviceItem->service_title }}">
            <div class="content-details">
              <h3>{{ $serviceItem->service_title }}</h3>
              <p>
                {{ Str::limit($serviceItem->service_desc, 200, '...') }}
              </p>
              <a href="/services/{{ $serviceItem->service_slug }}">Learn More &gt;</a>
            </div>
          </div>
        </div>
      @endforeach


      <!-- TAB 4 -->
      <div class="tab-content" id="tab4">
        <div class="content-wrapper">
          <img src="{{ asset('img/photo-1451187580459-43490279c0fa.jpg') }}" alt="More Services">
          <div class="content-details">
            <h3>More Services</h3>
            <p>
              We also provide IT consulting, cloud infrastructure services, system integration, and digital transformation solutions to support business growth.
            </p>
            <a href="/services">More Services &gt;</a>
          </div>
        </div>
      </div>

  </section>

  <section class="working-process">
    <div class="container">
        <!-- Section Header -->
        <div class="section-header" style=" padding: 0 40px;">
          <div class="sh-title">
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
      <div class="section-header">
        <div class="sh-grid">
          <div class="sh-left">
            <div class="sh-highlight">
              <p><i class="bi bi-diamond-fill"></i> Our Products</p>
            </div>

            <div class="sh-title">
              <h2>Enterprise-ready solutions  to transform your business.</h2>
            </div>
          </div>

          <div class="sh-description">
            <p>
              Everything you need to make smarter desicions and  accelerate your business operational smoothly - SMEs friendly.
            </p>
          </div> 
        </div>  
        

        
      </div>

      <!-- Products Grid -->
      <div class="products-grid">
        <!-- Product 1 -->

        @if ($product)
          @foreach ($product as $product)
            <div class="product-card">
              <div class="popular-badge">Popular</div>
              <div class="product-header">
                <div class="icon-wrapper">
                  <img src="{{ asset('storage/' . $product->file_path) }}" alt="">
                </div>
                <div>
                  <span class="product-category">{{ $product->product_type }}</span>
                  <h3 class="product-name">{{ $product->product_name }}</h3>
                  <p class="product-description">{{ Str::limit($product->product_desc, 120, '...') }}</p>
                  
                  <div class="features">
                          @foreach($product->features->take(4) as $feature)
                              <span class="feature"><i class="bi bi-lightning-charge-fill"></i> {{ $feature->feature_title }}</span>
                          @endforeach
                          @if($product->features->count() > 4)
                              <span class="feature more">+ More</span>
                          @endif
                      </div>
                  <a href="{{ $product->product_url ?: '#' }}" target="_blank" rel="noopener noreferrer" class="learn-more-btn">
                      Learn More >
                  </a>
                </div>
              </div>
            </div>
          @endforeach
        @endif
      </div>

      <!-- View All Button -->
      <div class="view-all">
        <a href="/software-solutions">All Products &rarr;</a>
      </div>
    </div>
  </section>

  <section class="trust-section">
    <div class="container">
      
      <!-- Section Header -->
        <div class="section-header">
          <div class="sh-highlight">
            <p><i class="bi bi-diamond-fill"></i>Trust & Security</p>
          </div>

          <div class="sh-title">
            <h2>Enterprise-Grade Security & Compliance</h2>
          </div>

          <div class="sh-description">
            <p>
              Your security is our priority. We maintain the highest standards of compliance and data protection.
            </p>
          </div>
        </div>

      <!-- Guarantees Grid -->
      <div class="guarantees-grid">
        <div class="guarantee-card">
          <div class="guarantee-icon"><i class="bi bi-shield-plus"></i></div>
          <h3 class="guarantee-title">99.9% Uptime SLA</h3>
          <p class="guarantee-desc">Guaranteed service availability with financial backing</p>
        </div>

        <div class="guarantee-card">
          <div class="guarantee-icon"><i class="bi bi-lock"></i></div>
          <h3 class="guarantee-title">Data Protection</h3>
          <p class="guarantee-desc">Enterprise-grade encryption at rest and in transit</p>
        </div>

        <div class="guarantee-card">
          <div class="guarantee-icon"><i class="bi bi-award"></i></div>
          <h3 class="guarantee-title">Quality Guarantee</h3>
          <p class="guarantee-desc">Not satisfied? We'll make it right or refund you</p>
        </div>

        <div class="guarantee-card">
          <div class="guarantee-icon"><i class="bi bi-check-circle"></i></div>
          <h3 class="guarantee-title">No Lock-in</h3>
          <p class="guarantee-desc">Flexible contracts with easy exit options</p>
        </div>
      </div>

      <!-- Certifications & Partners -->
      <div class="trust-grid">
        

        @php
          $institution = \App\Models\Institution::select('institution_name', 'file_path')
                        ->get();
        @endphp 

        <!-- Partners -->
        <div class="trust-card">
          <h3 class="trust-title"><i class="bi bi-people"></i> Education Partners</h3>
          <!-- Swiper -->
          <div class="partner-l-con">
            <div class="partner-logos swiper trusted-swiper-2">
              <div class="swiper-wrapper">
                @foreach ($institution as $institutions)
                  <div class="swiper-slide">
                    <img src="{{ asset('storage/' . $institutions->file_path) }}" class="trustedp-logo" alt="{{ $institutions->institution_name }}">
                  </div>
                @endforeach
                
              </div>
            </div>
          </div>
          
        </div>

        @php
          $partners = \App\Models\Partner::select('partner_name', 'file_path')
                        ->get();
        @endphp 

        <!-- Partners -->
        <div class="trust-card">
          <h3 class="trust-title"><i class="bi bi-people"></i> Trusted Partners</h3>
          <!-- Swiper -->
          <div class="partner-l-con">
            <div class="partner-logos swiper trusted-swiper-2">
              <div class="swiper-wrapper">
                @foreach ($partners as $partner)
                  <div class="swiper-slide">
                    <img src="{{ asset('storage/' . $partner->file_path) }}" class="trustedp-logo" alt="{{ $partner->partner_name }}">
                  </div>
                @endforeach
                
              </div>
            </div>
          </div>
          
        </div>
      </div>

      <div class="trust-card">
          <h3 class="trust-title"><i class="bi bi-shield-check"></i> Certifications & Compliance</h3>
          <div class="trust-items-grid">
            <div class="trust-item">
              <span class="trust-name">SOC 2 Type II</span>
              <span class="trust-status">Certified</span>
            </div>
            <div class="trust-item">
              <span class="trust-name">ISO 27001</span>
              <span class="trust-status">Certified</span>
            </div>
            <div class="trust-item">
              <span class="trust-name">HIPAA</span>
              <span class="trust-status">Compliant</span>
            </div>
            <div class="trust-item">
              <span class="trust-name">GDPR</span>
              <span class="trust-status">Compliant</span>
            </div>
            <div class="trust-item">
              <span class="trust-name">PCI DSS</span>
              <span class="trust-status">Level 1</span>
            </div>
          </div>
        </div>

      <div class="stats-grid">
        <div class="stats-card">
          <div class="stats-text">
            <h3>2k+</h3>
            <p>Clients Served Globally</p>
          </div>
        </div>
        <div class="stats-card">
          <div class="stats-text">
            <h3>500+</h3>
            <p>Projects Delivered</p>
          </div>
        </div>
        <div class="stats-card">
          <div class="stats-text">
            <h3>15+</h3>
            <p>Years of Experiences</p>
          </div>
        </div>
        <div class="stats-card">
          <div class="stats-text">
            <h3>24/7</h3>
            <p>Customer Support</p>
          </div>
        </div>
      </div>

      <!-- Security Badge -->
      <div class="security-badge">
        <p><i class="bi bi-shield-check"></i> All data protected with <strong>256-bit AES encryption</strong></p>
        
      </div>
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



  <section class="blog-section">

      <div class="container">
          <div class="sec-grid">

              <div class="section-header">
                  <div class="sh-highlight">
                      <p><i class="bi bi-diamond-fill"></i> Latest Insight</p>
                  </div>

                  <div class="sh-title">
                      <h2>Stay Informed with our latest Insights & News</h2>
                  </div>

                  <div class="view-all">
                      <a class="btn-view" href="{{ route('frontend.insights.index') }}">View All ></a>
                  </div>
              </div>

              <!-- Featured Insight -->
              @foreach ($featuredInsight as $insight)
                  <article class="blog-featured">
                      <img src="{{ asset('storage/' . $insight->featured_image) }}" alt="">
                      <div class="overlay"></div>
                      <div class="featured-content">
                          <p>
                              <i class="bi bi-calendar-check"></i> {{ $insight->created_at->format('d M Y') }}
                              |
                              <i class="bi bi-person"></i> {{ $insight->author }}
                          </p>

                          <h2>{{ Str::limit($insight->title, 40, '...') }}</h2>

                          <p>{{ Str::limit(strip_tags($insight->content), 150, '...') }}</p>

                          <a class="read-more" href="{{ route('insights.show', $insight->slug) }}">
                              Read More >
                          </a>
                      </div>
                  </article>
              @endforeach

          </div>


          <!-- Secondary Insights -->
          <div class="latest-blogs">
              <div class="blog-grid">
                  @foreach ($secondaryInsights as $insight)
                      <article class="latest-card">
                          <img src="{{ asset('storage/' . $insight->featured_image) }}" alt="">
                          <div class="overlay"></div>

                          <div class="card-content">
                              <p>  
                                  <i class="bi bi-calendar-check"></i> {{ $insight->created_at->format('d M Y') }}
                                  | 
                                  <i class="bi bi-person"></i> {{ $insight->author }}
                              </p>

                              <h3>{{ Str::limit($insight->title, 60, '...') }}</h3>

                              <p>{{ Str::limit(strip_tags($insight->content), 120, '...') }}</p>

                              <a class="read-more" href="{{ route('insights.show', $insight->slug) }}">
                                  Read More >
                              </a>
                          </div>
                      </article>
                  @endforeach
              </div>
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