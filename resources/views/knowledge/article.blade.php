<x-page-layout>
<article class="container py-5 knowledge-center">
@include('knowledge.breadcrumbs',['category'=>$article->category])@include('knowledge.nav')@if($preview)<p class="alert alert-warning">Private preview — {{ $article->status }}. Not a public publication.</p>
@endif<h1>{{ $article->title }}</h1>
<p class="lead">{{ $article->excerpt }}</p>
<p>{{ $article->published_at?->format('j M Y') }}@if($article->author) · {{ $article->author->name }}@endif</p>
@if($article->featuredImage && ($preview || $article->featuredImage->isPublic()))<img class="img-fluid mb-4" style="max-height:480px" src="{{ route($preview?'knowledge.admin.assets.show':'knowledge.media',$article->featuredImage) }}" alt="{{ $article->image_alt ?: $article->title }}">
@endif @if($rendered['toc'])<nav class="border rounded p-3 mb-4" aria-label="Table of contents">
<h2 class="h5">On this page</h2>
<ul>
@foreach($rendered['toc'] as $heading)<li>
<a href="#{{ $heading['id'] }}">{{ $heading['title'] }}</a>
</li>
@endforeach</ul>
</nav>
@endif<div class="knowledge-rich">{!! $rendered['html'] !!}</div>
@php $attachments=$article->assets()->where('is_active',true)->where('role','attachment')->get()->filter(fn($asset)=>$preview || $asset->isPublic()); @endphp @if($attachments->isNotEmpty())<h2 class="h4 mt-4">Attachments</h2>
<ul>
@foreach($attachments as $asset)<li>
<a href="{{ route($preview?'knowledge.admin.assets.show':'knowledge.media',$asset) }}">{{ $asset->original_name }}</a>
</li>
@endforeach</ul>
@endif @if($related->isNotEmpty())<h2 class="h3 mt-4">Related articles</h2>
@include('knowledge.cards',['items'=>$related])@endif @include('knowledge.faq-section')<nav class="d-flex justify-content-between my-4" aria-label="Previous and next articles">
@if($previous)<a href="{{ route('knowledge.show',$previous->slug) }}">← {{ $previous->title }}</a>
@endif @if($next)<a href="{{ route('knowledge.show',$next->slug) }}">{{ $next->title }} →</a>
@endif</nav>
@include('knowledge.feedback',['record'=>$article])</article>
</x-page-layout>
