<x-app-layout>
    <div class="max-w-4xl mx-auto p-4 sm:p-6 space-y-6 text-gray-900 dark:text-gray-100">
        <h1 class="text-2xl font-semibold">Account Security</h1>
        @if(session('success'))<p role="status" class="p-4 rounded-md bg-green-50 text-green-800">{{ session('success') }}</p>@endif
        @if($errors->any())<div role="alert" class="p-4 rounded-md bg-red-50 text-red-800"><p class="font-semibold">Please check the form.</p><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <section class="p-4 sm:p-6 bg-white dark:bg-gray-800 shadow sm:rounded-lg space-y-3">
            <h2 class="text-lg font-medium break-words">{{ $user->name }}</h2>
            <p class="break-words">{{ $user->email }} · {{ $user->account_status }} · {{ $user->email_verified_at ? 'Email verified' : 'Email unverified' }}</p>
            <p>Last successful login: {{ $user->last_login_at ? $user->last_login_at->format('d M Y H:i').' UTC' : 'None recorded' }}</p>
            <p>Roles: {{ $user->roles->pluck('name')->join(', ') ?: 'No staff roles' }}</p>
            <a class="inline-block underline rounded focus:ring-2 focus:ring-indigo-500" href="{{ route('profile.edit') }}">Update profile and password</a>
            @if($user->pending_email || !$user->email_verified_at)
                <div class="pt-3 space-y-3 border-t border-gray-200 dark:border-gray-700">
                    @if($user->pending_email)
                        <p class="break-words">Pending email: {{ $user->pending_email }}. Your current address remains in use.</p>
                        <p>{{ \App\Services\EmailReservations::active($user) ? 'Confirm ownership before '.$user->pending_email_expires_at->format('d M Y H:i').' UTC.' : 'This request has expired. Request a new verification or cancel it.' }}</p>
                    @else
                        <p>Confirm ownership of your current email address. Verification does not change your roles or access.</p>
                    @endif
                    <div class="flex flex-wrap gap-3">
                        <form method="post" action="{{ route('staff.email.resend') }}">@csrf<x-primary-button>Send verification</x-primary-button></form>
                        @if($user->pending_email)<form method="post" action="{{ route('staff.email.cancel') }}">@csrf<x-secondary-button type="submit">Cancel email request</x-secondary-button></form>@endif
                    </div>
                </div>
            @endif
        </section>

        <section class="p-4 sm:p-6 bg-white dark:bg-gray-800 shadow sm:rounded-lg space-y-3">
            <h2 class="text-lg font-medium">Sign out of other sessions</h2>
            <p>Sign out your other browsers and remembered logins. This confirmed session remains signed in.</p>
            <form method="post" action="{{ route('account.sessions.revoke') }}" class="space-y-4">
                @csrf
                <div><x-input-label for="session-password" value="Confirm current password"/><x-text-input class="mt-1 block w-full" name="current_password" type="password" id="session-password" autocomplete="current-password" required/></div>
                <x-primary-button>Sign out other sessions</x-primary-button>
            </form>
        </section>

        <section class="p-4 sm:p-6 bg-white dark:bg-gray-800 shadow sm:rounded-lg space-y-3">
            <h2 class="text-lg font-medium">Your account activity</h2>
            <div class="overflow-x-auto"><table class="w-full text-sm text-left"><thead><tr class="border-b border-gray-200 dark:border-gray-700"><th scope="col" class="px-3 py-2 whitespace-nowrap">When (UTC)</th><th scope="col" class="px-3 py-2">Activity</th></tr></thead><tbody>
                @forelse($logs as $log)<tr class="border-b border-gray-200 dark:border-gray-700"><td class="px-3 py-2 whitespace-nowrap">{{ $log->created_at }}</td><td class="px-3 py-2">{{ $log->action }}</td></tr>@empty<tr><td class="px-3 py-3" colspan="2">No recorded activity.</td></tr>@endforelse
            </tbody></table></div>
            {{ $logs->links('pagination::tailwind') }}
        </section>
    </div>
</x-app-layout>
