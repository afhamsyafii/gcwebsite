<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>{{ $role->exists ? 'Edit Role' : 'Create Role' }}</x-slot:title>
</x-admin.page-heading>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ $role->exists ? route('access.roles.update',$role) : route('access.roles.store') }}">
@csrf @if($role->exists)@method('PUT')@endif
<div class="card"><div class="card-body py-3">
<label for="role-name" class="form-label">Role name</label><input id="role-name" class="form-control" name="name" required maxlength="100" value="{{ old('name',$role->name) }}" @if($role->is_system)readonly @endif>
<label for="role-description" class="form-label mt-3">Description</label><textarea id="role-description" class="form-control" name="description" maxlength="2000">{{ old('description',$role->description) }}</textarea>
</div></div>
<h2>Permission Matrix</h2><p>Unchecked permissions are denied. You cannot grant privileges you do not hold.</p>
<div class="row">
@foreach(config('rbac.modules') as $module=>$actions)
<div class="col-md-6 col-xl-4"><fieldset class="card"><div class="card-body py-3"><legend class="h5">{{ ucfirst($module) }}</legend>
@foreach($actions as $action)@php($permission=$module.'.'.$action)
<div class="form-check"><input class="form-check-input" type="checkbox" id="permission-{{ $module }}-{{ $action }}" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission,old('permissions',$selected))) @disabled(!\App\Security\Rbac::isSuper(auth()->user()) && !\App\Security\Rbac::assigned(auth()->user(),$permission))>
<label class="form-check-label" for="permission-{{ $module }}-{{ $action }}">{{ ucfirst($action) }}</label></div>
@endforeach</div></fieldset></div>
@endforeach</div>
<button class="btn btn-primary" type="submit">Save Role</button><a class="btn btn-secondary ms-2" href="{{ route('access.roles') }}">Cancel</a>
</form>

</x-admin-layout>
