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
            <img src="{{ \App\Support\PublicImages::url($service->file_path) }}" alt="">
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
            
            <form action="{{ route('services.quote', $service->service_slug) }}" method="POST" data-website-message>
              @csrf
              <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
              @if(isset($submissionError))<div class="alert alert-danger" role="alert">{{ $submissionError }}</div>@endif
              @if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
              <label for="quote-full_name">Your Name</label>
              <input id="quote-full_name" maxlength="255" value="{{ old('full_name') }}" type="text" name="full_name" placeholder="Your Name" required>
              <label for="quote-email">Your Email</label>
              <input id="quote-email" maxlength="254" value="{{ old('email') }}" type="email" name="email" placeholder="Your Email" required>
              <label for="quote-phone">Your Phone Number</label>
              <input id="quote-phone" maxlength="20" value="{{ old('phone') }}" type="text" name="phone" placeholder="Your Phone Number" required>
              <label for="quote-message">Your Message</label>
              <textarea id="quote-message" name="message" maxlength="10000" placeholder="Your Message" required>{{ old('message') }}</textarea>
              <button type="submit">Submit</button>
              @if (session('success'))
                <div class="alert alert-success mt-3" role="status">{{ session('success') }}</div>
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
              @if($phoneLink = \App\Support\ContactLinks::phone($company->phone))<a href="{{ $phoneLink }}" class="contact-btn">{{ $company->phone }}</a>@else<span>{{ $company->phone }}</span>@endif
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
          <div class="sh-title justify-items-center">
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
                <i class="{{ $relatedService->service_icon }}" aria-hidden="true"></i>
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
<script src="{{ asset('js/website-messages.js') }}" defer></script>
</x-page-layout>
