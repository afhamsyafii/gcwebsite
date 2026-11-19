<x-admin-layout>
<main id="main" class="main">
    <div class="pagetitle"><h1>SEO Management</h1></div>
    @include('admin.seo.feedback')
    <div class="mb-3"><a class="btn btn-primary" href="{{ route('seo.settings') }}">Global SEO Settings</a></div>
    <p>Only implemented corporate pages and renderable public content are listed. Insight and Careers placeholders are excluded until their public features are completed.</p>
    <form method="get" class="mb-3 d-flex gap-2"><label class="visually-hidden" for="search">Search pages</label><input class="form-control" id="search" name="search" value="{{ request('search') }}" placeholder="Search pages" maxlength="200"><button class="btn btn-outline-primary">Search</button></form>
    <div class="card"><div class="card-body pt-4"><div class="table-responsive"><table class="table">
        <thead><tr><th>Page</th><th>Public URL</th><th>SEO title / description</th><th>Indexing</th><th>Health</th><th>Action</th></tr></thead><tbody>
        @forelse($rows as $row)<tr>
            <td>{{ $row['content']['title'] ?? 'Homepage' }}</td>
            <td><a href="{{ $row['content']['path'] }}" target="_blank" rel="noopener">{{ $row['content']['path'] }}</a></td>
            <td>{{ $row['meta']['title'] }}<p class="small text-muted">{{ $row['meta']['description'] }}</p></td>
            <td>{{ $row['meta']['robots'] }}<p class="small">Sitemap: {{ $row['meta']['sitemap'] ? 'included if canonical' : 'excluded' }}</p></td>
            <td>@forelse($row['issues'] as $issue)<div class="small">{{ $issue }}</div>@empty<span class="badge text-bg-success">Ready</span>@endforelse</td>
            <td>@can('settings.update')<a class="btn btn-outline-primary btn-sm" href="{{ route('seo.edit', $row['content']['reference']) }}">Edit SEO</a>@endcan</td>
        </tr>@empty<tr><td colspan="6">No matching public pages.</td></tr>@endforelse
        </tbody></table></div>{{ $rows->links('pagination::bootstrap-5') }}</div></div>
</main>
</x-admin-layout>
