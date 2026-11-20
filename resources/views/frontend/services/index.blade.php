<x-page-layout title="Business Services" :links="[['label' => 'Services']]">
    <section class="service-hero">
        <div class="container">
            <div class="service-hero-grid">
                <div class="service-hero-text">
                    <div class="section-header">

                        <div class="sh-title">
                            <h2>Transform Your Business with Smart Digital Solutions</h2>
                        </div>
                        <div class="sh-description">
                            <p>Our services are designed to simplify processes, enhance productivity, and support your organisation’s digital transformation journey.</p>
                        </div>
                        <div class="view-all">
                            <a class="btn-view" href="/contact-us">Contact Us ></a>
                        </div>
                    </div>
                </div>
                <div class="service-hero-img">
                    <img src="{{ asset('img/service.png') }}" alt="">
                </div>
            </div>
        </div>
    </section>

    <section class="page-services-list">
        <div class="container">
            <div class="section-header">
                <div class="sh-highlight">
                    <p><i class="bi bi-diamond-fill"></i> Explore Services</p>
                </div>
                <div class="sh-title">
                    <h2>High Impact IT Services to grow your business</h2>
                </div>
            </div>
            <div class="page-services-grid">
                @php
                    $str = Illuminate\Support\Str::class;
                    // Get the footer menu
                    $serviceItem = \App\Models\Service::select('file_path', 'service_title', 'service_desc', 'service_icon', 'id', 'service_slug')
                                ->get();
                @endphp

                @forelse ( $serviceItem as $serviceItem )
                    <div class="page-service-card">
                        <img src="{{ \App\Support\PublicImages::url($serviceItem->file_path) }}" alt="{{ $serviceItem->service_title }}">
                        <div class="overlay"></div>
                        <div class="service-content">
                            <div class="icon">
                                <img src="{{ \App\Support\PublicImages::url($serviceItem->service_icon) }}" alt="">
                            </div>
                            <h3>{{ $serviceItem->service_title }}</h3>
                            <p>{{ Str::limit($serviceItem->service_desc, 100, '...') }}</p>
                            <a href="/services/{{ $serviceItem->service_slug }}" class="read-more">Read More ></a>
                        </div>
                    </div>
                @empty
                    <p>No services are listed at the moment. Please contact us for assistance.</p>
                @endforelse

                
            </div>
        </div>
    </section>
</x-page-layout>