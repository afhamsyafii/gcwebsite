<x-page-layout title="Contact Us" :links="[['label' => 'Contact Us']]">

  @php
    $company = \App\Models\CompanyDetails::first() ?? new \App\Models\CompanyDetails;
  @endphp

    <section id="contact" class="contact-section">


      <div class="container">

        <div class="row gy-5 align-items-stretch">

          <div class="col-lg-5" >
            <div class="info-panel">
              <div class="panel-header">
                <span class="section-badge">
                  <i class="bi bi-chat-dots-fill"></i>
                  Get In Touch
                </span>
                <h3>Let's Bring Your Vision to Life</h3>
              </div>

              <div class="contact-methods">
                <div class="method-item">
                  <div class="method-icon">
                    <i class="bi bi-envelope-paper-fill"></i>
                  </div>
                  <div class="method-details">
                    <span class="method-label">Email Us</span>
                    <a href="mailto:sxaxax@example.com">{{ $company->email }}</a>
                  </div>
                </div>

                <div class="method-item">
                  <div class="method-icon">
                    <i class="bi bi-headset"></i>
                  </div>
                  <div class="method-details">
                    <span class="method-label">Call Us</span>
                    <a href="tel:+15558901234">{{ $company->phone }}</a>
                  </div>
                </div>

                <div class="method-item">
                  <div class="method-icon">
                    <i class="bi bi-pin-map-fill"></i>
                  </div>
                  <div class="method-details">
                    <span class="method-label">Visit Us</span>
                    <span>{{ $company->address }}</span>
                  </div>
                </div>
              </div>

              <div class="stats-strip">
                <div class="stat-item">
                  <span class="stat-number">98%</span>
                  <span class="stat-text">Satisfaction</span>
                </div>
                <div class="stat-item">
                  <span class="stat-number">24/7</span>
                  <span class="stat-text">Support</span>
                </div>
                <div class="stat-item">
                  <span class="stat-number">3.2k</span>
                  <span class="stat-text">Projects</span>
                </div>
              </div>

              <div class="social-connect">
                <span>Follow Us</span>
                <div class="social-icons">
                  <a href="{{ $company->facebook ?: '#' }}" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                  <a href="{{ $company->tiktok ?: '#' }}" aria-label="Tiktok"><i class="bi bi-tiktok"></i></a>
                  <a href="{{ $company->instagram ?: '#' }}" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                  <a href="{{ $company->youtube ?: '#' }}" aria-label="Youtube"><i class="bi bi-youtube"></i></a>
                </div>
              </div>
            </div>
          </div><!-- End Info Panel -->

          <div class="col-lg-7" >
            <div class="form-card">
              <div class="form-card-header">
                <div class="header-icon">
                  <i class="bi bi-send-fill"></i>
                </div>
                <div class="header-text">
                  <h4>Send Us a Message</h4>
                  <p>Fill out the form and our team will respond within 24 hours.</p>
                </div>
              </div>

              <form action="{{ route('contact.store') }}" method="post" class="php-email-form">
                @csrf
                <div class="row g-4">
                  <div class="col-md-6">
                    <div class="input-group-custom">
                      <label>Your Name</label>
                      <div class="input-wrapper">
                        <i class="bi bi-person"></i>
                        <input type="text" name="full_name" placeholder="John Doe" value="{{ old('full_name') }}" required="">
                        @error('full_name')
                          <div class="error-txt">{{ $message }}</div>
                        @enderror
                      </div>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="input-group-custom">
                      <label>Email Address</label>
                      <div class="input-wrapper">
                        <i class="bi bi-envelope"></i>
                        <input type="email" name="email" placeholder="john@example.com" value="{{ old('email') }}" required="">
                        @error('email')
                          <div class="error-txt">{{ $message }}</div>
                        @enderror
                      </div>
                    </div>
                  </div>

                  <div class="col-6">
                    <div class="input-group-custom">
                      <label>Phone Number</label>
                      <div class="input-wrapper">
                        <i class="bi bi-telephone"></i>
                        <input type="text" name="phone" placeholder="Enter your phone number" value="{{ old('phone') }}" required="">
                        @error('phone')
                          <div class="error-txt">{{ $message }}</div>
                        @enderror
                      </div>
                    </div>
                  </div>

                  <div class="col-6">
                    <div class="input-group-custom">
                      <label>Subject</label>
                      <div class="input-wrapper">
                        <i class="bi bi-chat-square-text"></i>
                        <input type="text" name="subject" placeholder="How can we help?" value="{{ old('subject') }}" required="">
                        @error('subject')
                          <div class="error-txt">{{ $message }}</div>
                        @enderror
                      </div>
                    </div>
                  </div>

                  <div class="col-12">
                    <div class="input-group-custom">
                      <label>Your Message</label>
                      <div class="input-wrapper textarea-wrapper">
                        <i class="bi bi-pencil-square"></i>
                        <textarea name="message" rows="5" placeholder="Tell us about your project..." required="">{{ old('message') }}</textarea>
                        @error('message')
                          <div class="error-txt">{{ $message }}</div>
                        @enderror
                      </div>
                    </div>
                  </div>
                </div>

                <div class="form-actions">
                  

                  <button type="submit" class="btn-submit">
                    <span>Send Message</span>
                    <i class="bi bi-arrow-right-circle-fill"></i>
                  </button>

                  @if (session('success'))
                    <div class="alert alert-success mt-3">{{ session('success') }}</div>
                  @endif

                  <div class="secure-note">
                    <i class="bi bi-lock-fill"></i>
                    <span>Your data is encrypted and secure</span>
                  </div>
                </div>
              </form>
            </div>
          </div><!-- End Form Card -->

        </div>


      </div>

    </section><!-- /Contact Section -->

    <!-- Optional JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://smtpjs.com/v3/smtp.js"></script>

    <section class="map-section">
      <div class="container">
        <div class="map_link">
          @if($company->map_embed)
          <iframe src="{{ $company->map_embed }}" sandbox="allow-scripts allow-same-origin allow-popups" referrerpolicy="no-referrer" frameborder="0" allowfullscreen></iframe>
          @endif
        </div>
      </div>
    </section>

    
</x-page-layout>