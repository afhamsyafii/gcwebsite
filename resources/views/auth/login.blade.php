<x-guest-layout>
    <x-slot:title>{{ __('Sign in') }} | Gold-Cheers</x-slot:title>

    <x-auth.heading :title="__('Welcome back.')" :description="__('Sign in to your Gold-Cheers account.')" />
    <x-auth.status :message="session('status')" />

    <form class="auth-form" method="POST" action="{{ route('login') }}">
        @csrf
        <x-auth.field name="email" type="email" :label="__('Email address')" :value="old('email')"
            autocomplete="username" placeholder="name@company.com" required />
        <x-auth.field name="password" type="password" :label="__('Password')"
            autocomplete="current-password" :placeholder="__('Enter your password')" required />

        <div class="auth-options">
            <label for="remember_me" class="auth-remember">
                <input id="remember_me" type="checkbox" name="remember" @checked(old('remember'))>
                {{ __('Remember me') }}
            </label>
            @if (Route::has('password.request'))
                <a class="auth-secondary" href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
            @endif
        </div>

        <x-security.recaptcha scope="login" />
        <x-auth.action>{{ __('Sign in') }}</x-auth.action>
    </form>
</x-guest-layout>
