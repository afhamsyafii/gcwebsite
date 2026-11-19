<x-page-layout>
<section class="container py-5 knowledge-center">
<h1>Search the Knowledge Center</h1>
@include('knowledge.nav')@include('knowledge.search-form')@forelse($results as $result)<article class="border-bottom py-3">
<h2 class="h4">
<a href="{{ $search->url($result) }}">{{ $result->title }}</a>
</h2>
<small>{{ ucfirst($result->type) }}</small>
<p>{{ \App\Services\Seo\MetadataText::plain($result->summary,250) }}</p>
</article>
@empty<p>No published content matches. Try another search term.</p>
@endforelse<div class="mt-4">{{ $results->links() }}</div>
</section>
</x-page-layout>
