@if(!$user->is_admin)
    @include('profile.partials.security-ordinary')
@else
<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>Account Security</x-slot:title>
</x-admin.page-heading>
@include('admin.users.partials.feedback')
<div class="card mb-4"><div class="card-body pt-4"><h2 class="h5">{{ $user->name }}</h2><p>{{ $user->email }} · {{ $user->account_status }} · {{ $user->email_verified_at ? 'Email verified' : 'Email unverified' }}</p><p>Last successful login: {{ $user->last_login_at ? $user->last_login_at->format('d M Y H:i').' UTC' : 'None recorded' }}</p><p>Roles: {{ $user->roles->pluck('name')->join(', ') ?: 'No staff roles' }}</p><a href="{{ route('profile.edit') }}">Update profile and password</a>
@if($user->pending_email || !$user->email_verified_at)<div class="alert alert-info mt-3">@if($user->pending_email)Confirm ownership of {{ $user->pending_email }} to complete verification. Your current address remains in use. {{ \App\Services\EmailReservations::active($user) ? 'Confirmation expires '.$user->pending_email_expires_at->format('d M Y H:i').' UTC.' : 'This request has expired; request a new verification or cancel it.' }}@else Confirm ownership of your current email address. No role or access change is granted by verification.@endif<form method="post" action="{{ route('staff.email.resend') }}">@csrf<button class="btn btn-sm btn-outline-primary mt-2">Send verification</button></form>@if($user->pending_email)<form method="post" action="{{ route('staff.email.cancel') }}">@csrf<button class="btn btn-sm btn-outline-secondary mt-2">Cancel email request</button></form>@endif</div>@endif</div></div>
<div class="card mb-4"><div class="card-body pt-4"><h2 class="h5">Sign out of other sessions</h2><p>Revokes all older sessions and remembered logins using the server-side security version, regardless of session storage driver. This successfully confirmed session remains signed in.</p><form method="post" action="{{ route('account.sessions.revoke') }}">@csrf<label for="session-password" class="form-label">Confirm current password</label><input class="form-control mb-3" name="current_password" type="password" id="session-password" autocomplete="current-password" required><button class="btn btn-outline-danger" type="submit">Sign out other sessions</button></form></div></div>
<div class="card"><div class="card-body pt-4"><h2 class="h5">Your account activity</h2><x-admin.table-region label="Records">
<table class="table"><thead><tr><th scope="col">When (UTC)</th><th scope="col">Activity</th></tr></thead><tbody>@forelse($logs as $log)<tr><td>{{ $log->created_at }}</td><td>{{ $log->action }}</td></tr>@empty<tr><td colspan="2">No recorded activity.</td></tr>@endforelse</tbody></table>
</x-admin.table-region>{{ $logs->links('pagination::bootstrap-5') }}</div></div>
</x-admin-layout>

@endif
