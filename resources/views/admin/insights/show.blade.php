<x-admin-layout>
<main id="main" class="main">
    <h1>{{ $insight->title }}</h1>
    <p>{{ ucfirst($insight->status) }} @if($insight->category) · {{ $insight->category->name }} @endif</p>
    <div class="card"><div class="card-body py-3">{!! $insight->content !!}</div></div>
    @if(\App\Models\Insight::published()->whereKey($insight->id)->exists())<p><a href="{{ route('insights.show',$insight->slug) }}" target="_blank" rel="noopener">View public article</a></p>@endif
    <a href="{{ route('insights.index') }}" class="btn btn-secondary">Back to Insights</a>
</main>
</x-admin-layout>
