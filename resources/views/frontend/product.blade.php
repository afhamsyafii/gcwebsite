<x-page-layout title="Software Solutions" :links="[['label' => 'Software Solutions']]">
    <section class="product-page">
        <div class="container">

            <div class="section-header">
                <div class="sh-highlight">
                    <p><i class="bi bi-diamond-fill"></i> Our Products</p>
                </div>

                <div class="sh-title justify-items-center">
                    <h2>Powerful Software Solutions for Modern Businesses</h2>
                </div>

                <div class="sh-description">
                    <p>
                    Explore our suite of battle-tested products trusted by thousands of companies worldwide. Subscribe and start building today.
                    </p>
                </div>
            </div>

            @php
                $str = Illuminate\Support\Str::class;
                // Get the footer menu
                $products = \App\Models\Product::with('features', 'pricing')
                            ->where('status', true) 
                            ->get();
                        
            @endphp

            @forelse ( $products as $product )
                <div class="product-list">

                    <div class="product-header">
                        <div class="icon-box" >
                                <img src="{{ \App\Support\PublicImages::url($product->file_path) }}"
                                    width="90"
                                    alt="{{ $product->product_name }}">
                        </div>
                        <h2>{{ $product->product_name }}</h2>
                        <p><strong>{{ $product->product_type }}</strong></p>
                        <p>{{ $product->product_desc }}</p>

                        <div class="cta-url">
                            @if($product->product_url)
                                <a href="{{ $product->product_url ?: '#' }}" target="_blank" rel="noopener noreferrer">
                                    Visit Product >
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- FEATURES -->
                    @if($product->features->count())
                    <div class="features">
                        @foreach($product->features as $feature)
                            <div class="feature-card"><i class="bi bi-check-circle"></i> {{ $feature->feature_title }}</div>
                        @endforeach
                    </div>
                    @endif

                    {{-- PRICING --}}
                    @if($product->pricing->count())
                    <div class="pricing-wrapper mt-5">
                        <div class="row justify-content-center">

                            @foreach($product->pricing as $plan)

                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="pricing-card {{ $plan->is_popular ? 'popular' : '' }}">

                                    @if($plan->is_popular)
                                        <div class="popular-badge2">
                                            Most Popular
                                        </div>
                                    @endif

                                    <div class="pricing-header text-center">
                                        <h4 class="plan-name">{{ $plan->pricing_name }}</h4>

                                        <div class="plan-price">
                                            <span class="currency">RM</span>
                                            <span class="amount">{{ number_format($plan->price, 2) }}</span>
                                            <span class="duration">/{{ ucfirst($plan->pricing_duration) }}</span>
                                        </div>
                                    </div>

                                    @if($plan->pricing_details)
                                        <div class="pricing-details text-center">
                                            <p>{!! nl2br(e($plan->pricing_details)) !!}</p>
                                        </div>
                                    @endif

                                    <div class="text-center mt-4">
                                        @if($product->product_url)<a href="{{ $product->product_url }}" class="pricing-btn" target="_blank" rel="noopener noreferrer">Get Started</a>@else<span class="pricing-btn" aria-disabled="true">Get Started</span>@endif
                                    </div>

                                </div>
                            </div>

                            @endforeach

                        </div>
                    </div>
                    @endif

                </div>
                
                <hr>

            @empty
                <p>No software solutions are listed at the moment. Please contact us for assistance.</p>
            @endforelse

        </div>
    </section>
</x-page-layout>