<nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Staff management">
<a href="{{ route('users.overview') }}" class="btn btn-outline-primary btn-sm">Staff dashboard</a>
<a href="{{ route('users.index') }}" class="btn btn-outline-primary btn-sm">All users</a>
@can('users.create')<a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">Create new</a>@endcan
@if(auth()->user()->can('roles.manage') && auth()->user()->can('users.create') && auth()->user()->can('users.update'))<a href="{{ route('staff.invitations.index') }}" class="btn btn-outline-primary btn-sm">Invitations</a>@endif
@can('roles.view')<a href="{{ route('access.roles') }}" class="btn btn-outline-secondary btn-sm">Roles &amp; permissions</a>@endcan
<a href="{{ route('account.security') }}" class="btn btn-outline-secondary btn-sm">My account security</a>
</nav>
