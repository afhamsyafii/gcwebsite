@php
    $description = trim($product->product_desc ?? '');
    $featureHighlights = $product->features->take(4);
    $moreFeatures = $product->features->count() - $featureHighlights->count();
    $productUrl = $product->product_url;
    $productUrl = $productUrl === '#' ? null : $productUrl;
    $externalProduct = $productUrl && !str_starts_with($productUrl, '/') && !str_starts_with($productUrl, '#');
    $enquiryUrl = url('/contact-us').'#contact';
@endphp
<article class="software-card software-card--tone-{{ ($product->id - 1) % 4 }}" aria-labelledby="software-product-{{ $product->id }}" data-software-card="{{ $categoryKey }}">
    <div class="software-card__showcase">
        <div class="software-card__logo">
            <div class="software-card__logo-tile">
                <img src="{{ \App\Support\PublicImages::url($product->file_path) }}" alt="" width="112" height="112" loading="lazy" decoding="async">
            </div>
        </div>
        <div class="software-card__content">
            <p class="software-kicker" data-software-index>{{ $category }}</p>
            <h3 id="software-product-{{ $product->id }}" data-software-index>{{ $product->product_name }}</h3>
            @if($description !== '')
                <p class="software-card__excerpt">{{ Str::limit(Str::squish($description), 180) }}</p>
            @endif
            @if($featureHighlights->isNotEmpty())
                <ul class="software-highlights" aria-label="Key features" role="list">
                    @foreach($featureHighlights as $feature)
                        <li><i class="bi bi-check2" aria-hidden="true"></i> {{ $feature->feature_title }}</li>
                    @endforeach
                    @if($moreFeatures > 0)
                        <li class="software-highlights__more">+{{ $moreFeatures }} more</li>
                    @endif
                </ul>
            @endif
            <a class="software-button" href="{{ $productUrl ?? $enquiryUrl }}"
                @if($externalProduct) target="_blank" rel="noopener noreferrer" @endif>
                {{ $productUrl ? 'Visit Product' : 'Enquire Now' }}
                <span class="visually-hidden"> for {{ $product->product_name }}{{ $externalProduct ? ' (opens in a new tab)' : '' }}</span>
                <i class="bi {{ $externalProduct ? 'bi-arrow-up-right' : 'bi-arrow-right' }}" aria-hidden="true"></i>
            </a>
        </div>
    </div>

    <details class="software-details">
        <summary>
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <span>Product Details &amp; Pricing<span class="visually-hidden"> for {{ $product->product_name }}</span></span>
            <i class="bi bi-chevron-down software-details__chevron" aria-hidden="true"></i>
        </summary>

        <div class="software-details__body">
            @if($description !== '')
                <div>
                    <h4>About this product</h4>
                    <p class="software-preline" data-software-index>{{ $description }}</p>
                </div>
            @endif

            @if($product->features->isNotEmpty())
                <div>
                    <h4>All features</h4>
                    <ul class="software-feature-list" role="list">
                        @foreach($product->features as $feature)
                            <li data-software-index><i class="bi bi-check2" aria-hidden="true"></i>{{ $feature->feature_title }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <h4>Pricing</h4>
                @if($product->pricing->isNotEmpty())
                    <ul class="software-plans" role="list">
                        @foreach($product->pricing as $plan)
                            <li class="software-plan{{ $plan->is_popular ? ' software-plan--popular' : '' }}">
                                <div class="software-plan__head">
                                    <h5>{{ $plan->pricing_name }}</h5>
                                    @if($plan->is_popular)
                                        <span class="software-plan__badge">Most Popular</span>
                                    @endif
                                </div>
                                <p class="software-plan__price">
                                    <strong>RM {{ number_format($plan->price, 2) }}</strong>
                                    @if($plan->pricing_duration)
                                        <span>/ {{ $plan->pricing_duration }}</span>
                                    @endif
                                </p>
                                @if($plan->pricing_details)
                                    <p class="software-preline">{{ $plan->pricing_details }}</p>
                                @endif
                                <a class="software-button software-button--outline" href="{{ $productUrl ?? $enquiryUrl }}"
                                    @if($externalProduct) target="_blank" rel="noopener noreferrer" @endif>
                                    {{ $productUrl ? 'Visit Product Website' : 'Enquire About Pricing' }}
                                    <span class="visually-hidden"> for {{ $product->product_name }}{{ $externalProduct ? ' (opens in a new tab)' : '' }}</span>
                                    <i class="bi {{ $externalProduct ? 'bi-arrow-up-right' : 'bi-arrow-right' }}" aria-hidden="true"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p>Contact us for current pricing and package options.</p>
                    <a class="software-button software-button--outline" href="{{ $enquiryUrl }}">
                        Enquire About Pricing<span class="visually-hidden"> for {{ $product->product_name }}</span>
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </div>
    </details>
</article>
