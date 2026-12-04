<x-guest-layout>
    <x-slot:title>{{ __('Verify email') }} | Gold-Cheers</x-slot:title>

    <x-auth.heading :title="__('Verify your email address.')" :description="__('Check your inbox and follow the verification link to secure your account. If you didn’t receive it, you can request another.')"
        icon="envelope-check" />

    @if (session('status') === 'verification-link-sent')
        <x-auth.status :message="__('A new verification link has been sent to your email address.')" />
    @endif

    <form class="auth-form" method="POST" action="{{ route('verification.send') }}">
        @csrf
        <x-auth.action>{{ __('Resend verification email') }}</x-auth.action>
    </form>

    <form class="auth-secondary-group" method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="auth-secondary">{{ __('Log out') }}</button>
    </form>
</x-guest-layout>
