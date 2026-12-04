<x-guest-layout>
    <x-slot:title>{{ __('Staff invitation') }} | Gold-Cheers</x-slot:title>

    <x-auth.heading :title="__('Join the Gold-Cheers staff portal')" :description="__('Enter the invited email address and choose a password to activate your account.')" icon="person-check" />

    <noscript>
        <p class="auth-status">{{ __('JavaScript is required to securely read the private invitation link. Enable it and reopen your email.') }}</p>
    </noscript>

    <form class="auth-form" method="POST" action="{{ route('staff.invitation.accept', $invitation) }}" data-invitation-form>
        @csrf
        <input type="hidden" name="invitation_token">
        <p class="auth-feedback" data-invitation-feedback role="alert"></p>
        <x-auth.field id="invitation-email" name="email" type="email" :label="__('Invited email address')"
            autocomplete="email" required />
        <x-auth.field id="invitation-password" name="password" type="password" :label="__('New password')"
            :hint="__('Use at least 12 characters.')" minlength="12" autocomplete="new-password" required />
        <x-auth.field id="invitation-confirmation" name="password_confirmation" type="password" :label="__('Confirm password')"
            minlength="12" autocomplete="new-password" required />
        <x-security.recaptcha scope="staff_invitation" />
        <x-auth.action data-invitation-submit disabled>
            <span data-invitation-label>{{ __('Activate staff account') }}</span>
            <span data-invitation-busy hidden>{{ __('Activating…') }}</span>
        </x-auth.action>
        <p class="auth-hint">{{ __('Expired or replaced links cannot be reused. Contact your administrator if you need another invitation.') }}</p>
    </form>
</x-guest-layout>
