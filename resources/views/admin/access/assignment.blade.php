<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>Assign User Roles</x-slot:title>
</x-admin.page-heading>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<p>{{ $member->name }} — {{ $member->email }}</p>
@if(\App\Security\Rbac::hasSuperRole($member) || $member->id===auth()->id())
<div class="alert alert-warning">Your own security assignment and Super Admin membership cannot be changed here. Use the reviewed CLI process.</div>
@else
<form method="POST" action="{{ route('access.assign',$member) }}">@csrf @method('PUT')
<fieldset class="card"><div class="card-body py-3"><legend class="h5">Roles</legend>
@foreach($roles as $role)<div class="form-check"><input id="role-{{ $role->id }}" type="checkbox" class="form-check-input" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id,old('roles',$member->roles->pluck('id')->all())))><label class="form-check-label" for="role-{{ $role->id }}">{{ $role->name }}</label></div>@endforeach
</div></fieldset>
<input type="hidden" name="cms_access" value="0"><div class="form-check mb-3"><input id="cms-access" class="form-check-input" type="checkbox" name="cms_access" value="1" @checked(old('cms_access',$member->is_admin))><label class="form-check-label" for="cms-access">Enable CMS access (also requires explicit permissions)</label></div>
<input type="hidden" name="is_active" value="0"><div class="form-check mb-3"><input id="account-active" class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active',$member->is_active))><label class="form-check-label" for="account-active">Account active</label></div>
<p class="text-muted">Saving enrolls this account in RBAC and revokes its sessions. No legacy fallback applies afterward.</p><button class="btn btn-primary">Save Assignment</button>
</form>@endif

</x-admin-layout>
