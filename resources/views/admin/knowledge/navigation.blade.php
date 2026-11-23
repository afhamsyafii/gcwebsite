<nav class="admin-module-nav" aria-label="Knowledge management">
    @can('knowledge.view')<a href="{{ route('knowledge.admin.articles.index') }}" @if(request()->routeIs('knowledge.admin.articles.*')) aria-current="location" @endif>Articles</a>@endcan
    @can('knowledge.categories')<a href="{{ route('knowledge.admin.categories.index') }}" @if(request()->routeIs('knowledge.admin.categories.*')) aria-current="location" @endif>Categories</a>@endcan
    @can('faqs.view')<a href="{{ route('faq.admin.index') }}" @if(request()->routeIs('faq.admin.*')) aria-current="location" @endif>FAQs</a>@endcan
    @can('knowledge.feedback')<a href="{{ route('knowledge.admin.feedback') }}" @if(request()->routeIs('knowledge.admin.feedback')) aria-current="page" @endif>Feedback</a>@endcan
    @if(request()->routeIs('faq.admin.*'))
        @can('faqs.create')@unless(request()->routeIs('faq.admin.create'))<a class="btn btn-primary btn-sm mb-1" href="{{ route('faq.admin.create') }}">Create FAQ</a>@endunless @endcan
    @else
        @can('knowledge.create')@unless(request()->routeIs('knowledge.admin.articles.create'))<a class="btn btn-primary btn-sm mb-1" href="{{ route('knowledge.admin.articles.create') }}">Create article</a>@endunless @endcan
    @endif
</nav>
<x-admin.feedback/>
