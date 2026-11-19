<x-page-layout :title="$service->service_title"
    :links="[
        ['label' => 'Services', 'url' => '/services'],
        ['label' => $service->service_title]
    ]">
    <section class="service-container d-flex">
      <div class="container row">
        <div class="content col-lg-8">
          <div class="service-content">
            <h2>{{ $service->service_title }}</h2>
            <p>{{ $service->service_desc }}</p>
            <img src="{{ asset('storage/' . $service->file_path) }}" alt="">
            {!! $service->service_content !!}
          </div>
        </div>
        <div class="side col-lg-4">
          <div class="service-offered">
            <div class="service-o-head">
              <div class="popular-icon">
                <i class="bi bi-tools"></i>
              </div>
              <h3 class="title">Service Offered</h3>
            </div>
            
            <hr>
              @php
                    $serviceItem = \App\Models\Service::select('service_title', 'service_slug')
                                ->take(6)
                                ->get();
              @endphp
            <ul class="servicelist">
              @foreach ( $serviceItem as $serviceItem )
                <li class="service-point"><a href="/services/{{ $serviceItem->service_slug }}">{{ $serviceItem->service_title}}</a></li>
              @endforeach
            </ul>
          </div>
          <div class="service-form" id="service-form">
            <div class="service-f-head">
              <div class="popular-icon">
                <i class="bi bi-envelope"></i>
              </div>
              <h3 class="title">Request a Quote</h3>
            </div>
            
            <hr>
            
            <form action="{{ route('services.quote', request()->slug) }}" method="POST">
              @csrf
              <input type="text" name="full_name" placeholder="Your Name" required>
              <input type="email" name="email" placeholder="Your Email" required>
              <input type="text" name="phone" placeholder="Your Phone Number" required>
              <textarea name="message" placeholder="Your Message" required></textarea>
              <button type="submit">Submit</button>
              @if (session('success'))
                <div class="alert alert-success mt-3">{{ session('success') }}</div>
              @endif
            </form>
          </div>
          <div class="service-cta">
            <div class="service-c-head">
              <div class="popular-icon">
                <i class="bi bi-telephone"></i>
              </div>
              <h3 class="title">Contact Us</h3>
            </div>
            <div class="service-c-text">
              <hr>
            
              <p>Have questions or need assistance? Our team is here to help! Contact us today to discuss your needs and how we can assist you.</p>
              @php
                  $company = \App\Models\CompanyDetails::first() ?? new \App\Models\CompanyDetails;
              @endphp
              <a href="tel: {{ $company->phone }}" class="contact-btn">{{ $company->phone }}</a>
            </div>
            
          </div>
        </div>
                    
      </div>
    </section>

    <section class="related-service">
      <div class="container">
        <div class="section-header">
          <div class="sh-highlight">
            <p><i class="bi bi-diamond-fill"></i> More</p>
          </div>
          <div class="sh-title">
            <h2>Related Services</h2>
          </div>
        </div>

        <div class="r-s-grid">
          @php
              $str = Illuminate\Support\Str::class;
              $relatedServices = \App\Models\Service::where('id', '!=', $service->id)
                                  ->take(3)
                                  ->get();
          @endphp
          @foreach ($relatedServices as $relatedService)
            <div class="r-s-card">
              <div class="icon">
                <img src="{{ asset('storage/' . $relatedService->service_icon) }}" alt="">
              </div>
              <a href="/services/{{ $relatedService->service_slug }}">
                <h3>{{ $relatedService->service_title }}</h3>
                <p>{{ Str::limit($relatedService->service_desc, 80, '...') }}</p>
              </a>
            </div>
          @endforeach
        </div>
        
      </div>
    </section>
</x-page-layout>