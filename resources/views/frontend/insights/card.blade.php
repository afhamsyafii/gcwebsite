<article class="insight-card">
    @php $image=$presentation->image($item); @endphp
    <a class="insight-card__media" href="{{ route('insights.show',$item->slug) }}" tabindex="-1" aria-hidden="true">
        @if($image)
            <img src="{{ parse_url($image['url'],PHP_URL_PATH) }}" alt="" width="{{ $image['width'] }}" height="{{ $image['height'] }}" loading="lazy">
        @else
            <span class="insight-placeholder">Gold-Cheers <span>Insights &amp; Company News</span></span>
        @endif
    </a>
    <div class="insight-card__body">
        @if($item->category)<span class="insight-category">{{ $item->category->name }}</span>@endif
        <h2 class="h4"><a href="{{ route('insights.show',$item->slug) }}">{{ $item->title }}</a></h2>
        <p class="insight-meta"><time datetime="{{ $item->publicDate()?->toAtomString() }}">{{ $item->publicDate()?->format('j M Y') }}</time>@if($item->author) · {{ $item->author }}@endif</p>
        <p>{{ $presentation->excerpt($item) }}</p>
        @if($item->tags->isNotEmpty())<ul class="insight-tags" aria-label="Article tags">@foreach($item->tags as $tag)<li>{{ $tag->name }}</li>@endforeach</ul>@endif
        <a class="insight-read" href="{{ route('insights.show',$item->slug) }}">Read more<span class="visually-hidden">: {{ $item->title }}</span> <span aria-hidden="true">→</span></a>
    </div>
</article>
