<x-admin-layout>
<main id="main" class="main">
    <div class="pagetitle"><h1>Pages - {{ $group?->group_name ?? 'All pages' }}</h1></div>
    <section class="section">
        @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
        <div class="mb-3 d-flex gap-3">
            @can('pages.create')<a class="btn btn-primary" href="{{ $group ? route('custom.pages.create', $group) : route('pages.create') }}">Create New Pages</a>@endcan
            <a class="btn btn-secondary" href="{{ route('page-groups.index') }}">Page Group</a>
        </div>
        <div class="card"><div class="card-body pt-4"><div class="table-responsive">
            <table class="table datatable">
                <thead><tr><th>#</th><th>Page Name</th><th>Group</th><th>Type</th><th>Url</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($pages as $page)
                    <tr>
                        <td>{{ $loop->iteration }}</td><td>{{ $page->page_name }}</td><td>{{ $page->group->group_name ?? 'N/A' }}</td>
                        <td><span class="badge text-bg-secondary">{{ ['wysiwyg'=>'WYSIWYG','html'=>'HTML','static'=>'STATIC'][$page->page_type] ?? $page->page_type }}</span></td>
                        <td><a href="{{ $page->full_url }}" target="_blank" rel="noopener"><code>{{ $page->full_url }}</code></a></td>
                        <td><span class="badge {{ $page->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $page->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>
                            @if(auth()->user()->can('pages.update') && (!$page->is_active || auth()->user()->can('pages.publish')))
                                <a class="btn btn-outline-primary btn-sm" href="{{ route('custom.pages.edit', $page) }}"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit</a>
                            @endif
                            @if(auth()->user()->can('pages.delete') && (!$page->is_active || auth()->user()->can('pages.publish')))
                                <form class="d-inline" method="post" action="{{ route('custom.pages.destroy', $page) }}" onsubmit="return confirm('Delete this page?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-trash" aria-hidden="true"></i> Delete</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">No pages found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div></div>
    </section>
</main>
</x-admin-layout>
