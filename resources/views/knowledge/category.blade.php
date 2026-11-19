<x-page-layout>
<section class="container py-5 knowledge-center">
@include('knowledge.breadcrumbs')@include('knowledge.nav')<h1>{{ $category->name }}</h1>
<p>{{ $category->description }}</p>
@if($category->image?->isPublic())<img class="img-fluid mb-3" style="max-height:260px" src="{{ route('knowledge.media',$category->image) }}" alt="{{ $category->name }}">
@endif @foreach($children as $child)<p>
<a href="{{ route('knowledge.category',$child->slug) }}">{{ $child->name }}</a> ({{ $child->articles_count }})</p>
@endforeach @include('knowledge.search-form')<h2 class="h3 mt-4">Articles</h2>
@include('knowledge.cards',['items'=>$articles])<div class="mt-4">{{ $articles->links() }}</div>
@include('knowledge.faq-section')</section>
</x-page-layout>
