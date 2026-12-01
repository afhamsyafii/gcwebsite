<x-front-layout>
    <x-slot:head>@vite(['resources/css/newsroom.css', 'resources/js/newsroom.js'])</x-slot:head>

    <div class="insights-public newsroom">
        <x-breadcrumb compact :title="$insight->title" :links="[['url' => route('frontend.insights.index'), 'label' => 'Insights'], ['label' => $insight->title]]" />
        <article class="container insight-detail" aria-labelledby="insight-title">
            <header class="insight-article-header">
                @if($insight->category)
                    <p class="insight-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> <a href="{{ route('frontend.insights.index', ['category' => $insight->category_id]) }}">{{ $insight->category->name }}</a></p>
                @endif
                <h1 id="insight-title">{{ $insight->title }}</h1>
                @if($summary['excerpt'] !== '')<p class="insight-deck">{{ $summary['excerpt'] }}</p>@endif
                <div class="insight-byline">
                    <div>
                        @if(filled($insight->author))<p class="insight-author">{{ $insight->author }}</p>@endif
                        <p class="insight-meta">
                            @if($date = $insight->publicDate())<time datetime="{{ $date->toDateString() }}">{{ $date->format('j M Y') }}</time>@endif
                            @if($summary['minutes'])<span>{{ $summary['minutes'] }} min read</span>@endif
                        </p>
                    </div>
                    @include('frontend.insights.share')
                </div>
            </header>

            @if($image = $presentation->image($insight))
                <img class="insight-featured" src="{{ parse_url($image['url'], PHP_URL_PATH) }}" alt="{{ $insight->title }}" width="{{ $image['width'] }}" height="{{ $image['height'] }}" fetchpriority="high">
            @endif

            <div class="insight-reading{{ $reading['toc'] !== [] ? ' insight-reading--with-toc' : '' }}">
                @if($reading['toc'] !== [])
                    <aside class="insight-article-aside">
                        <details open class="insight-contents">
                            <summary id="insight-contents">In this article</summary>
                            <nav aria-labelledby="insight-contents">
                                <ul>
                                    @foreach($reading['toc'] as $section)
                                        <li @class(['insight-contents__nested' => $section['level'] === 3])><a href="#{{ rawurlencode($section['id']) }}">{{ $section['title'] }}</a></li>
                                    @endforeach
                                </ul>
                            </nav>
                        </details>
                    </aside>
                @endif
                <div class="insight-article-body">
                    <div class="insight-rich">{!! $reading['html'] !!}</div>
                    @if($insight->tags->isNotEmpty())
                        <ul class="insight-tags" aria-label="Article tags">
                            @foreach($insight->tags->sortBy('name') as $tag)
                                <li><a href="{{ route('frontend.insights.index', ['tag' => $tag->id]) }}">{{ $tag->name }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="insight-back"><a href="{{ route('frontend.insights.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to Insights</a></p>
                </div>
            </div>

            @if($related->isNotEmpty())
                <section class="insight-related" aria-labelledby="insight-related">
                    <h2 id="insight-related">Continue reading.</h2>
                    <div class="insight-grid">
                        @foreach($related as $item)
                            @include('frontend.insights.card', ['variant' => 'related'])
                        @endforeach
                    </div>
                </section>
            @endif
        </article>
    </div>
</x-front-layout>
