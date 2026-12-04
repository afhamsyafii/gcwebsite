<x-guest-layout>
    <x-slot:title>{{ __('Reset password') }} | Gold-Cheers</x-slot:title>

    <x-auth.heading :title="__('Reset your password.')" :description="__('Choose a new password to secure your account.')" icon="key" />

    <form class="auth-form" method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-auth.field name="email" type="email" :label="__('Email address')" :value="old('email', $request->email)"
            autocomplete="username" required />
        <x-auth.field name="password" type="password" :label="__('New password')"
            :hint="__('Use at least 8 characters.')" minlength="8" autocomplete="new-password" required />
        <x-auth.field name="password_confirmation" type="password" :label="__('Confirm password')"
            minlength="8" autocomplete="new-password" required />
        <x-security.recaptcha scope="reset_password" />
        <x-auth.action>{{ __('Reset password') }}</x-auth.action>
    </form>

    <div class="auth-secondary-group">
        <a class="auth-secondary" href="{{ route('password.request') }}">{{ __('Request a new reset link') }}</a>
    </div>
</x-guest-layout>
