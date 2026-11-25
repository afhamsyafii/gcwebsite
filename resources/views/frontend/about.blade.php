    <x-page-layout title="About Us" :links="[['label' => 'About Us']]">
        <section id="about" class="about-section">
            <div class="container">

                <!-- Section Header -->
                <div class="section-header">
                    <div class="sh-grid">
                        <div class="sh-left">
                            <div class="sh-highlight">
                            <p><i class="bi bi-diamond-fill"></i> About Us</p>
                            </div>

                            <div class="sh-title">
                            <h2>Digital Transforming Brands, Elevating Reach Crafting Success</h2>
                            </div>
                        </div>

                        <div class="sh-description">
                            <p>
                            Empower lives with cutting-edge tech. Our mission is to create impactful, innovative experiences that resonate and inspire positive change.
                            </p>
                        </div>   
                    </div>     
                </div>

                <div class="about-content-grid">
                    <div class="about-text">
                        <p class="about-desc">DiGiTaL @ GC is an IT Company under the name of Gold-Cheers Holding (M) Sdn. Bhd. Here, we envisioned a future where technology serves as a bridge, bringing individuals and communities closer together.</p>
                        <div class="about-point">
                            <div class="point">
                                <i class="bi bi-check-circle-fill"></i>
                                <h3>Innovative Solutions</h3>
                                <p>deliver solutions that anticipate and meet evolving needs.</p>
                            </div>
                            <div class="point">
                                <i class="bi bi-check-circle-fill"></i>
                                <h3>User-Centric Approach</h3>
                                <p>Customer satisfaction is our ultimate measure of success.</p>
                            </div>
                            <div class="point">
                                <i class="bi bi-check-circle-fill"></i>
                                <h3>Expert Team Member</h3>
                                <p>An SEO Optimization agency is company that specializes</p>
                            </div>
                            <div class="point">
                                <i class="bi bi-check-circle-fill"></i>
                                <h3>Custom SEO Support</h3>
                                <p>These agencies typically offer range of services aimed</p>
                            </div>
                        </div>
                    </div>
                    <div class="about-img">
                        <img src="{{ asset('img/Glass DIGITAL@GC Final.jpg') }}" alt="">
                    </div>
                </div>
            </div>
        </section>

        <section class="benefit-section">
            <div class="container">
                <div class="section-header">
                    <div class="sh-highlight">
                        <p><i class="bi bi-diamond-fill"></i> Our Benefit</p>
                    </div>

                    <div class="sh-title justify-items-center">
                        <h2>Deliver digital solutions <br> tailored to your business goals.</h2>
                    </div>

                </div>

                <div class="benefit-content-grid">
                    <div class="benefit-img">
                        <img src="{{ asset('img/GOLD CHEERS HOLDING0231.jpg') }}" alt="">
                        <!-- Play Button -->
                        <a href="{{ asset('img/URUSAN LEBIH MUDAH DENGAN PERISIAN SYSTEM DARI GOLD CHEERS SDN BHD.mp4') }}"
                        class="play-btn glightbox"
                        data-type="video">
                            <i class="bi bi-play-fill"></i> 
                        </a>
                    </div>
                    <div class="benefit-content">
                        <div class="benefit-point">
                            <h3>Business Growth Focused</h3>
                            <p>designed to increase efficiency and operational performance.</p>
                        </div>
                        <div class="benefit-point">
                            <h3>Secure & Compliant</h3>
                            <p>Align with compliance standards and data security.</p>
                        </div>
                        <div class="benefit-point">
                            <h3>Fast Implementation</h3>
                            <p>Quick deployment without compromising quality</p>
                        </div>
                        <div class="benefit-point">
                            <h3>Dedicated Support</h3>
                            <p>Continuous technical support and consultation</p>
                        </div>
                        <div class="benefit-point">
                            <h3>Modern Technology</h3>
                            <p>Built with scalable frameworks and cloud-ready infrastructure.</p>
                        </div>
                        <div class="benefit-point">
                            <h3>Data-Driven Strategy</h3>
                            <p>Insights and analytics that empower better decisions.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="team-section">
            <div class="container">
                <!-- Section Header -->
                <div class="section-header">
                    <div class="sh-grid">
                        <div class="sh-left">
                            <div class="sh-highlight">
                                <p><i class="bi bi-diamond-fill"></i> Team Member</p>
                            </div>

                            <div class="sh-title">
                                <h2>Experience Team Member</h2>
                            </div>
                        </div>
    
                    </div>     
                </div>

                <!-- Team Grid -->
                <div class="team-grid">

                    @php
                        $teams = \App\Models\Employee::select('employee_name', 'employee_designation', 'employee_twitter', 'employee_facebook', 'employee_instagram', 'employee_linkedln', 'file_path', 'sort_order')
                            ->get();
                    @endphp

                    @foreach ( $teams as $team )
                        <div class="team-card">
                            <div class="team-img">
                                <img src="{{ asset('storage/' . $team->file_path) }}" alt="Team Member">
                                <div class="team-social">
                                    <a href="{{ $team->employee_linkedln ?: '#' }}"><i class="bi bi-linkedin"></i></a>
                                    <a href="{{ $team->employee_twitter ?: '#' }}"><i class="bi bi-twitter-x"></i></a>
                                    <a href="{{ $team->employee_facebook ?: '#' }}"><i class="bi bi-facebook"></i></a>
                                    <a href="{{ $team->employee_instagram ?: '#' }}"><i class="bi bi-instagram"></i></a>
                                </div>
                            </div>
                            <div class="team-info">
                                <h4>{{ $team->employee_name ?: '#' }}</h4>
                                <span>{{ $team->employee_designation ?: '#' }}</span>
                            </div>
                        </div>
                    @endforeach
                    
                </div>

            </div>
        </section>

        <section class="cta-career" >
            <div class="container">
                <div class="cta-box">
                    <div class="cta-section">
                        <!-- Animated background elements -->
                        <div class="cta-bg-elements">
                            <span class="cta-circle circle-1"></span>
                            <span class="cta-circle circle-2"></span>
                            <span class="cta-circle circle-3"></span>
                        </div>
                        <div class="cta-content">
                            <span class="cta-label"><i class="bi bi-lightning-charge-fill"></i> Careers</span>
                            <h3>Want to Join Our Team?</h3>
                            <p>We're always looking for talented individuals who are passionate about technology and want to make a real impact. Explore our open positions and become part of something great.</p>
                            <div class="cta-buttons">
                                <a href="/careers" class="btn-cta-primary">View Open Positions ></i></a>
                                <a href="/contact-us" class="btn-cta-secondary"><i class="bi bi-cursor"></i> Submit Your Inquiry</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </x-page-layout>
