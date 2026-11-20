<x-page-layout title="Insights" :links="[['label' => 'Insights']]">
<section class="container py-5 insights-public">
    <link rel="stylesheet" href="{{ asset('css/insights.css') }}">
    <nav class="mb-4" aria-label="Insights breadcrumbs"><a href="/">Home</a> <span aria-hidden="true">/</span> <span aria-current="page">Insights</span></nav>
    <header class="insight-intro"><span class="insight-eyebrow">Gold-Cheers perspectives</span><h1>Insights &amp; Company News</h1><p>Explore our latest company updates, ideas and practical perspectives on business technology and digital transformation.</p></header>
    <form method="get" action="{{ route('frontend.insights.index') }}" class="insight-filters" aria-label="Filter insights">
        <div><label for="insight-search">Search insights</label><input id="insight-search" type="search" name="q" maxlength="120" value="{{ request('q') }}" placeholder="Search by keyword"></div>
        <div><label for="insight-category">Category</label><select id="insight-category" name="category"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string)request('category')===(string)$category->id)>{{ $category->name }}</option>@endforeach</select></div>
        <button type="submit" class="btn btn-primary">Apply filters</button><a href="{{ route('frontend.insights.index') }}">Clear filters</a>
    </form>
    @if($spotlight)
        <section class="insight-spotlight mb-5" aria-label="Latest insight"><p class="insight-eyebrow">Latest insight</p>@include('frontend.insights.card',['item'=>$spotlight])</section>
    @endif
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4"><h2 class="h3">{{ request()->filled('q') || request()->filled('category') ? 'Search results' : 'All published insights' }}</h2><p class="mb-0">{{ $insights->total() }} {{ $insights->total()===1?'article':'articles' }}</p></div>
    <div class="insight-grid">
        @forelse($insights as $item)
            @include('frontend.insights.card')
        @empty
            <div class="insight-empty"><h3 class="h4">{{ request()->filled('q') || request()->filled('category') ? 'No matching insights' : 'Updates are on the way' }}</h3><p>{{ request()->filled('q') || request()->filled('category') ? 'Try another keyword or choose a different category.' : 'Check back for the latest Gold-Cheers perspectives and company news.' }}</p></div>
        @endforelse
    </div>
    <div class="mt-5">{{ $insights->links('pagination::bootstrap-5') }}</div>
</section>
</x-page-layout>
