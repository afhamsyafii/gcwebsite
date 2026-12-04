<x-guest-layout>
    <x-slot:title>{{ __('Forgot password') }} | Gold-Cheers</x-slot:title>

    <x-auth.heading :title="__('Forgot your password?')" :description="__('Enter your email address to request a password reset link.')" icon="envelope-arrow-up" />
    <x-auth.status :message="session('status')" />

    <form class="auth-form" method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-auth.field name="email" type="email" :label="__('Email address')" :value="old('email')"
            autocomplete="username" placeholder="name@company.com" required />
        <x-security.recaptcha scope="forgot_password" />
        <x-auth.action>{{ __('Send reset link') }}</x-auth.action>
    </form>

    <div class="auth-secondary-group">
        <a class="auth-secondary" href="{{ route('login') }}">{{ __('Back to sign in') }}</a>
    </div>
</x-guest-layout>
