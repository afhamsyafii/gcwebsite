<x-page-layout>
<article class="container py-5 knowledge-center">
@include('knowledge.breadcrumbs',['category'=>$faq->category])@include('knowledge.nav')@if($preview)<p class="alert alert-warning">Private preview — {{ $faq->status }}.</p>
@endif<h1>{{ $faq->question }}</h1>
<p>{{ $faq->published_at?->format('j M Y') }}</p>
<div class="knowledge-rich">{!! $renderedAnswer ?? $faq->answer !!}</div>
@php $attachments=$faq->assets()->where('is_active',true)->get()->filter(fn($asset)=>$preview || $asset->isPublic()); @endphp @if($attachments->isNotEmpty())<h2 class="h4 mt-4">Attachments</h2>
<ul>
@foreach($attachments as $asset)<li>
<a href="{{ route($preview?'knowledge.admin.assets.show':'knowledge.media',$asset) }}">{{ $asset->original_name }}</a>
</li>
@endforeach</ul>
@endif @php $related=$faq->articles()->published()->with('category')->get(); @endphp @if($related->isNotEmpty())<h2 class="h3 mt-4">Related articles</h2>
@include('knowledge.cards',['items'=>$related])@endif @include('knowledge.feedback',['record'=>$faq])</article>
</x-page-layout>
