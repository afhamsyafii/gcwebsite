<x-page-layout>
<section class="container py-5 knowledge-center">
<h1>Knowledge Center</h1>
@include('knowledge.nav')@include('knowledge.search-form')<h2 class="h3 mt-4">Article categories</h2>
<div class="row">
@forelse($categories as $category)<div class="col-md-4 mb-3">
<a href="{{ route('knowledge.category',$category->slug) }}">{{ $category->name }}</a> <small>({{ $category->articles_count }} articles, {{ $category->faqs_count }} FAQs)</small>
<p>{{ $category->description }}</p>
</div>
@empty<p>No categories available yet.</p>
@endforelse</div>
@if($featured->isNotEmpty())<h2 class="h3 mt-4">Featured articles</h2>
@include('knowledge.cards',['items'=>$featured])@endif<h2 class="h3 mt-4">Latest articles</h2>
@include('knowledge.cards',['items'=>$recent])@if($popular->isNotEmpty())<h2 class="h3 mt-4">Helpful articles</h2>
@include('knowledge.cards',['items'=>$popular])@endif
@if($faqs->isNotEmpty())<h2 class="h3 mt-4">Featured FAQs</h2>
@include('knowledge.faq-section')@endif</section>
</x-page-layout>
