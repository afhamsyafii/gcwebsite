<x-front-layout>
    <x-slot:head>@vite('resources/css/newsroom.css')</x-slot:head>

    <div class="insights-public newsroom">
        <x-breadcrumb compact title="Insights" :links="[['label' => 'Insights']]" />

        <div class="container">
            <header class="insight-intro">
                <p class="insight-eyebrow"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Insights &amp; Company News</p>
                <div class="insight-intro__columns">
                    <h1>Perspectives that move businesses forward.</h1>
                    <p>Discover technology insights, company developments and stories shaping the future of digital business.</p>
                </div>
                <form id="insight-filters" method="get" action="{{ route('frontend.insights.index') }}" class="insight-filters" role="search" aria-label="Filter insights">
                    <label class="visually-hidden" for="insight-search">Search insights</label>
                    <div class="insight-search">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input id="insight-search" type="search" name="q" maxlength="120" value="{{ $filters['q'] ?? '' }}" placeholder="Search articles, topics and updates">
                        <button type="submit">Search</button>
                    </div>
                    @if(isset($filters['tag']))
                        <input type="hidden" name="tag" value="{{ $filters['tag'] }}">
                    @endif
                </form>
                <nav class="insight-topics" aria-label="Insight categories">
                    <a href="{{ route('frontend.insights.index', \Illuminate\Support\Arr::except($filters, 'category')) }}" @if(!isset($filters['category'])) aria-current="page" @endif>All articles</a>
                    @foreach($categories as $category)
                        <a href="{{ route('frontend.insights.index', array_replace($filters, ['category' => $category->id])) }}" @if((string)($filters['category'] ?? '') === (string)$category->id) aria-current="page" @endif>{{ $category->name }}</a>
                    @endforeach
                </nav>
                <div class="insight-results">
                    <p>{{ $insights->total() }} {{ Str::plural('article', $insights->total()) }}@if(isset($filters['q'])) matching “{{ $filters['q'] }}”@endif</p>
                    @if(isset($filters['tag']))<p>Topic: {{ $topic?->name ?? 'Unavailable topic' }}</p>@endif
                    @if(isset($filters['category']) && !$categories->firstWhere('id', $filters['category']))<p>Category unavailable</p>@endif
                    @if($filters !== [])<a href="{{ route('frontend.insights.index') }}">Clear filters</a>@endif
                </div>
            </header>

            @if($stories->isNotEmpty())
                <section class="insight-stories" aria-labelledby="insight-stories">
                    <h2 class="insight-eyebrow" id="insight-stories"><i class="bi bi-diamond-fill" aria-hidden="true"></i> Latest stories</h2>
                    <div class="insight-stories__layout">
                        @include('frontend.insights.card', ['item' => $stories->first(), 'variant' => 'lead'])
                        @if($stories->count() > 1)
                            <div class="insight-updates">
                                <h3>Latest updates</h3>
                                @foreach($stories->skip(1) as $item)
                                    @include('frontend.insights.card', ['variant' => 'update'])
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            @if($catalogue->isNotEmpty() || $stories->isEmpty())
                <section class="insight-catalogue" aria-labelledby="insight-catalogue">
                    <div class="insight-catalogue__header">
                        <h2 id="insight-catalogue">{{ $filters === [] ? 'Explore the latest.' : 'Search results' }}</h2>
                        @if($categories->isNotEmpty())
                            <div class="insight-category-picker">
                                <label class="visually-hidden" for="insight-category">Category</label>
                                <select id="insight-category" name="category" form="insight-filters">
                                    <option value="">All categories</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string)($filters['category'] ?? '') === (string)$category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                <button class="insight-filter-apply" type="submit" form="insight-filters">Apply category</button>
                            </div>
                        @endif
                    </div>
                    @if($catalogue->isNotEmpty())
                        <div class="insight-grid">
                            @foreach($catalogue as $item)
                                @include('frontend.insights.card')
                            @endforeach
                        </div>
                    @else
                        <div class="insight-empty">
                            <h3>{{ $filters === [] ? 'Updates are on the way' : 'No matching insights' }}</h3>
                            <p>{{ $filters === [] ? 'Check back for the latest Gold-Cheers perspectives and company news.' : 'Try another keyword, choose a different category or clear your filters.' }}</p>
                        </div>
                    @endif
                </section>
            @endif

            {{ $insights->onEachSide(1)->links('frontend.insights.pagination') }}
        </div>
    </div>
</x-front-layout>
