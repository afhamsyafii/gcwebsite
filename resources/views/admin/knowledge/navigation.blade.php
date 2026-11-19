<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Knowledge management">
@can('knowledge.view')<a class="btn btn-outline-primary btn-sm" href="{{ route('knowledge.admin.articles.index') }}">Articles</a>
@endcan
@can('knowledge.create')<a class="btn btn-primary btn-sm" href="{{ route('knowledge.admin.articles.create') }}">Create article</a>
@endcan
@can('knowledge.categories')<a class="btn btn-outline-primary btn-sm" href="{{ route('knowledge.admin.categories.index') }}">Categories</a>
@endcan
@can('faqs.view')<a class="btn btn-outline-primary btn-sm" href="{{ route('faq.admin.index') }}">FAQs</a>
@endcan
@can('faqs.create')<a class="btn btn-primary btn-sm" href="{{ route('faq.admin.create') }}">Create FAQ</a>
@endcan
@can('knowledge.feedback')<a class="btn btn-outline-secondary btn-sm" href="{{ route('knowledge.admin.feedback') }}">Feedback</a>
@endcan
</nav>
@include('admin.seo.feedback')
