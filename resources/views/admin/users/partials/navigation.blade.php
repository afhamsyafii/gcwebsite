<nav class="admin-module-nav" aria-label="Staff management">
    @can('users.view')
    <a href="{{ route('users.overview') }}" @if(request()->routeIs('users.overview')) aria-current="page" @endif>Staff dashboard</a>
    <a href="{{ route('users.index') }}" @if(request()->routeIs('users.index')) aria-current="page" @endif>All users</a>
    @endcan
    @if(Gate::allows(['users.view', 'users.create', 'users.update', 'roles.manage']))
        <a href="{{ route('staff.invitations.index') }}" @if(request()->routeIs('staff.invitations.index')) aria-current="page" @endif>Invitations</a>
    @endif
    @can('roles.view')<a href="{{ route('access.roles') }}">Roles &amp; permissions</a>@endcan
    <a href="{{ route('account.security') }}">My account security</a>
    @can('users.create')
        @unless(request()->routeIs('users.create'))<a href="{{ route('users.create') }}" class="btn btn-primary btn-sm mb-1"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Create new</a>@endunless
    @endcan
</nav>
