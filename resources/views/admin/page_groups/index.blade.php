<x-admin-layout>
<x-admin.page-heading description="Organize related custom pages into groups.">
    <x-slot:title>Page Groups</x-slot:title>
</x-admin.page-heading>
    <section class="section">
        @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="mb-3"><a class="btn btn-secondary" href="{{ route('pages.index') }}">All pages and standalone pages</a>@can('pages.create') <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#group-create">Create page group</button>@endcan</div>
        <div class="card"><div class="card-body pt-4"><x-admin.table-region label="Page Groups">
<table class="table"><thead><tr><th scope="col">Name</th><th scope="col">URL slug</th><th scope="col">Pages</th><th scope="col">Actions</th></tr></thead><tbody>
        @forelse($groups as $group)<tr><td>{{ $group->group_name }}</td><td>{{ $group->slug }}</td><td>{{ $group->pages_count }}</td><td><a class="btn btn-outline-primary btn-sm" href="{{ route('custom.pages.index', $group) }}">View pages</a> @can('pages.update')<button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#group-{{ $group->id }}">Edit</button>@endcan @can('pages.delete')<form class="d-inline" method="post" action="{{ route('page-groups.destroy', $group) }}" onsubmit="return confirm('Delete this empty group?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Delete</button></form>@endcan</td></tr>@empty<tr><td colspan="4">No page groups yet. Existing standalone pages remain available.</td></tr>@endforelse
        </tbody></table>
</x-admin.table-region></div></div>
        @can('pages.create')<div class="modal fade" id="group-create" tabindex="-1" aria-labelledby="group-create-label"><div class="modal-dialog"><div class="modal-content"><form method="post" action="{{ route('page-groups.store') }}">@csrf<div class="modal-header"><h2 id="group-create-label" class="modal-title fs-5">Create page group</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">@include('admin.page_groups.fields', ['member'=>null])</div><div class="modal-footer"><button class="btn btn-primary">Create group</button></div></form></div></div></div>@endcan
        @can('pages.update')@foreach($groups as $group)<div class="modal fade" id="group-{{ $group->id }}" tabindex="-1" aria-labelledby="group-label-{{ $group->id }}"><div class="modal-dialog"><div class="modal-content"><form method="post" action="{{ route('page-groups.update', $group) }}">@csrf @method('PUT')<input type="hidden" name="_content_version" value="{{ \App\Services\CmsPublishing::version($group) }}"><div class="modal-header"><h2 id="group-label-{{ $group->id }}" class="modal-title fs-5">Edit page group</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">@include('admin.page_groups.fields', ['member'=>$group])<p class="form-text">Groups with active pages require publishing permission to change. Move or delete current pages before deleting a group; deleted page records and URL history are retained.</p></div><div class="modal-footer"><button class="btn btn-primary">Save changes</button></div></form></div></div></div>@endforeach
@endcan
    </section>

</x-admin-layout>
