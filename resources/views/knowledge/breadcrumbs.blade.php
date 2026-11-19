<nav aria-label="Content breadcrumbs" class="mb-3">
<a href="/">Home</a> / <a href="{{ route('knowledge.index') }}">Knowledge Center</a>
@if(isset($category)) / <a href="{{ route('knowledge.category',$category->slug) }}">{{ $category->name }}</a>
@endif</nav>
