<x-admin-layout>
<x-admin.page-heading description="Review staff access and open a role assignment.">
    <x-slot:title>User-role Assignments</x-slot:title>
</x-admin.page-heading>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="GET" class="mb-3 admin-filter-toolbar"><label for="search">Search name or email</label><div class="input-group"><input id="search" name="search" class="form-control" value="{{ request('search') }}" maxlength="100"><button class="btn btn-primary">Search</button></div></form>
<div class="card"><div class="card-body table-responsive"><x-admin.table-region label="User-role Assignments">
<table class="table"><thead><tr><th scope="col">User</th><th scope="col">Roles</th><th scope="col">Status</th><th scope="col">CMS Access</th><th scope="col">Actions</th></tr></thead><tbody>
@forelse($users as $member)<tr><td>{{ $member->name }}<br><small>{{ $member->email }}</small></td><td>{{ $member->roles->pluck('name')->join(', ') ?: 'Unassigned' }}</td><td>{{ $member->is_active ? 'Active' : 'Inactive' }}</td><td>{{ $member->is_admin ? 'Enabled' : 'Disabled' }} / {{ $member->rbac_managed ? 'RBAC' : 'Legacy' }}</td><td>@if(auth()->user()->can('roles.manage') && auth()->user()->can('update',$member) && $member->id !== auth()->id() && !\App\Security\Rbac::hasSuperRole($member))<a class="btn btn-sm btn-outline-primary" href="{{ route('access.assignment',$member) }}">Assign Roles</a>@endif</td></tr>@empty<tr><td colspan="5">No matching users.</td></tr>@endforelse
</tbody></table>
</x-admin.table-region>{{ $users->links('pagination::bootstrap-5') }}</div></div>

</x-admin-layout>
