<x-admin-layout>
<main id="main" class="main">
    <h1>{{ $insight->title }}</h1>
    <p>{{ ucfirst($insight->status) }} @if($insight->category) · {{ $insight->category->name }} @endif</p>
    <div class="card"><div class="card-body py-3">{!! $insight->content !!}</div></div>
    <a href="{{ route('insights.index') }}" class="btn btn-secondary">Back to Insights</a>
</main>
</x-admin-layout>
