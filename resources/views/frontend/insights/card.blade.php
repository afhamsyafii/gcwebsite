@php
    $variant = $variant ?? 'standard';
    $image = $presentation->image($item);
    $date = $item->publicDate();
    $excerpt = in_array($variant, ['standard', 'lead'], true) ? $presentation->summary($item) : null;
    $heading = $variant === 'update' ? 'h4' : 'h3';
@endphp
<article class="insight-card insight-card--{{ $variant }}{{ $image ? '' : ' insight-card--text' }}">
    @if($image)
        <div class="insight-card__media">
            <img src="{{ parse_url($image['url'], PHP_URL_PATH) }}" alt="" width="{{ $image['width'] }}" height="{{ $image['height'] }}" @if($variant === 'lead') fetchpriority="high" @else loading="lazy" decoding="async" @endif>
        </div>
    @endif
    <div class="insight-card__body">
        @if($item->category)<p class="insight-category">{{ $item->category->name }}</p>@endif
        <{{ $heading }}><a href="{{ route('insights.show', $item->slug) }}">{{ $item->title }}</a></{{ $heading }}>
        <p class="insight-meta">
            @if($date)<time datetime="{{ $date->toDateString() }}">{{ $date->format('j M Y') }}</time>@endif
            @if($excerpt && $excerpt['minutes'])<span>{{ $excerpt['minutes'] }} min read</span>@endif
            @if($excerpt && filled($item->author))<span>{{ $item->author }}</span>@endif
        </p>
        @if($excerpt && $excerpt['excerpt'] !== '')<p class="insight-card__excerpt">{{ $excerpt['excerpt'] }}</p>@endif
    </div>
</article>
