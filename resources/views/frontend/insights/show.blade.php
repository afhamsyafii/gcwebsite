<x-page-layout>
<article class="container py-5 insights-public insight-detail">
    <link rel="stylesheet" href="{{ asset('css/insights.css') }}">
    <nav class="mb-4" aria-label="Insights breadcrumbs"><a href="/">Home</a> <span aria-hidden="true">/</span> <a href="{{ route('frontend.insights.index') }}">Insights</a> <span aria-hidden="true">/</span> <span aria-current="page">{{ $insight->title }}</span></nav>
    <header class="insight-intro">
        @if($insight->category)<a class="insight-category" href="{{ route('frontend.insights.index',['category'=>$insight->category_id]) }}">{{ $insight->category->name }}</a>@endif
        <h1>{{ $insight->title }}</h1>
        <p class="insight-meta"><time datetime="{{ $insight->publicDate()?->toAtomString() }}">{{ $insight->publicDate()?->format('j M Y') }}</time>@if($insight->author) · {{ $insight->author }}@endif</p>
        @if($insight->tags->isNotEmpty())<ul class="insight-tags" aria-label="Article tags">@foreach($insight->tags as $tag)<li>{{ $tag->name }}</li>@endforeach</ul>@endif
    </header>
    @php $image=$presentation->image($insight); @endphp
    @if($image)
        <img class="insight-featured" src="{{ parse_url($image['url'],PHP_URL_PATH) }}" alt="{{ $insight->title }}" width="{{ $image['width'] }}" height="{{ $image['height'] }}">
    @else
        <div class="insight-placeholder insight-featured" role="img" aria-label="Gold-Cheers Insights illustration">Gold-Cheers <span>Insights &amp; Company News</span></div>
    @endif
    <div class="insight-rich">{!! $insight->content !!}</div>
    <p class="mt-5"><a class="insight-read" href="{{ route('frontend.insights.index') }}">← Back to Insights</a></p>
    @if($related->isNotEmpty())
        <section class="mt-5 pt-4 border-top" aria-label="Related insights"><h2 class="h3 mb-4">Related insights</h2><div class="insight-grid">@foreach($related as $item)@include('frontend.insights.card')@endforeach</div></section>
    @endif
</article>
</x-page-layout>
