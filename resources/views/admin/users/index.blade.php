<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>User Management</x-slot:title>
    <x-slot:intro><p class="text-muted">Internal staff accounts and reviewed access.</p></x-slot:intro>
</x-admin.page-heading>
@include('admin.users.partials.navigation')
@include('admin.users.partials.feedback')
<div class="card"><div class="card-body pt-4">
<form method="get" class="row g-3 mb-4 admin-filter-toolbar" aria-label="Search and filter staff">
<div class="col-md-4"><label for="staff-search" class="form-label">Search name or email</label><input class="form-control" id="staff-search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Find a staff member"></div>
<div class="col-md-2"><label for="status-filter" class="form-label">Account status</label><select class="form-select" id="status-filter" name="status"><option value="">All statuses</option>@foreach(['active','inactive','suspended'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="role-filter" class="form-label">Assigned role</label><select class="form-select" id="role-filter" name="role"><option value="">All roles</option>@foreach($roles as $role)<option value="{{ $role->id }}" @selected((string)request('role') === (string)$role->id)>{{ $role->name }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="verification-filter" class="form-label">Email ownership</label><select class="form-select" id="verification-filter" name="verified"><option value="">All accounts</option><option value="yes" @selected(request('verified')==='yes')>Verified</option><option value="no" @selected(request('verified')==='no')>Unverified</option></select></div>
<div class="col-md-3"><label for="sort-filter" class="form-label">Sort by</label><select class="form-select" id="sort-filter" name="sort">@foreach(['name'=>'Name','email'=>'Email','created_at'=>'Created date','last_login_at'=>'Last login'] as $key=>$label)<option value="{{ $key }}" @selected(request('sort','name')===$key)>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="direction-filter" class="form-label">Order</label><select class="form-select" id="direction-filter" name="direction"><option value="asc" @selected(request('direction')!=='desc')>Ascending</option><option value="desc" @selected(request('direction')==='desc')>Descending</option></select></div>
<div class="col-md-2"><label for="page-size" class="form-label">Per page</label><select class="form-select" id="page-size" name="per_page">@foreach([20,50,100] as $size)<option @selected((int)request('per_page',20)===$size)>{{ $size }}</option>@endforeach</select></div>
<div class="col-md-4 d-flex align-items-end gap-2"><button class="btn btn-primary" type="submit">Apply filters</button><a class="btn btn-outline-secondary" href="{{ route('users.index') }}">Reset</a></div>
</form>
<x-admin.table-region label="Records">
<table class="table align-middle"><caption>{{ $users->total() }} staff accounts. Pending invitations appear separately in Invitations.</caption><thead><tr><th scope="col">Staff member</th><th scope="col">Roles</th><th scope="col">Account</th><th scope="col">Last login</th><th scope="col">Created</th><th scope="col">Actions</th></tr></thead><tbody>
@forelse($users as $member)<tr>
<td><div class="d-flex align-items-center gap-2"><x-staff-avatar :user="$member"/><div><a href="{{ route('users.show',$member) }}">{{ $member->name }}</a><div class="small text-muted text-break">{{ $member->email }}</div></div></div></td>
<td>@forelse($member->roles as $role)<span class="badge bg-light text-dark border mb-1">{{ $role->name }}</span> @empty<span class="text-muted">No staff roles</span>@endforelse</td>
<td><span class="badge {{ $member->is_active ? 'bg-success' : ($member->suspended_at ? 'bg-danger' : 'bg-secondary') }}">{{ $member->account_status }}</span><div class="small text-muted">{{ $member->email_verified_at ? 'Email verified' : 'Email unverified' }}{{ $member->pending_email ? ' · Change pending' : '' }}</div></td>
<td class="small">{{ $member->last_login_at?->format('d M Y H:i') ?? 'No successful login' }}</td><td class="small">{{ $member->created_at?->format('d M Y') }}</td>
<td><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('users.show',$member) }}">View</a>@can('update',$member)<a class="btn btn-sm btn-outline-secondary" href="{{ route('users.edit',$member) }}">Edit</a>@endcan</div></td>
</tr>@empty<tr><td colspan="6" class="text-center py-5 text-muted">No accounts match these filters. Try a different search or create a staff account.</td></tr>@endforelse
</tbody></table>
</x-admin.table-region>{{ $users->links('pagination::bootstrap-5') }}
</div></div></x-admin-layout>
