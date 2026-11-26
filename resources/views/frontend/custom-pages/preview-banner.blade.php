<div class="alert alert-info rounded-0 mb-0" role="status">
    Preview of saved content.
    @can('pages.update')
        @if(! $page->is_active || Gate::allows('pages.publish'))
            <a class="alert-link" href="{{ route('custom.pages.edit', $page) }}">Return to editor</a>
        @endif
    @endcan
</div>
