<x-admin-layout>
<x-admin.page-heading description="Review the permissions assigned to each staff role.">
    <x-slot:title>Roles & Permissions</x-slot:title>
</x-admin.page-heading>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<p>Custom roles grant only explicit module permissions. Super Admin membership is managed through the trusted CLI.</p>
@if(auth()->user()->can('roles.manage') && auth()->user()->can('permissions.manage'))<a class="btn btn-primary mb-3" href="{{ route('access.roles.create') }}">Create Role</a>@endif
<div class="card"><div class="card-body table-responsive"><x-admin.table-region label="Roles & Permissions">
<table class="table"><thead><tr><th scope="col">Role</th><th scope="col">Description</th><th scope="col">Users</th><th scope="col">Permissions</th><th scope="col">Actions</th></tr></thead><tbody>
@forelse($roles as $role)<tr><td>{{ $role->name }} @if($role->is_system)<span class="badge bg-secondary">System</span>@endif</td><td>{{ $role->description }}</td><td>{{ $role->users_count }}</td><td>{{ $role->permissions->count() }}</td><td>
@if($role->name !== 'Super Admin')@can('roles.manage')@can('permissions.manage')<a class="btn btn-sm btn-outline-primary" href="{{ route('access.roles.edit',$role) }}">Edit</a>@endcan
@if(!$role->is_system)<form method="POST" action="{{ route('access.roles.destroy',$role) }}" class="d-inline">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete unassigned role</button></form>@endif
@endcan @endif</td></tr>@empty<tr><td colspan="5">No roles installed. Use rbac:install through trusted CLI access.</td></tr>@endforelse
</tbody></table>
</x-admin.table-region>{{ $roles->links('pagination::bootstrap-5') }}</div></div>

</x-admin-layout>
