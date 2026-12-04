<x-guest-layout>
    <x-slot:title>{{ __('Confirm password') }} | Gold-Cheers</x-slot:title>

    <x-auth.heading :title="__('Confirm your identity.')" :description="__('For your security, please confirm your password before continuing.')" icon="shield-lock" />

    <form class="auth-form" method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <x-auth.field name="password" type="password" :label="__('Current password')"
            autocomplete="current-password" required />
        <x-auth.action>{{ __('Confirm password') }}</x-auth.action>
    </form>
</x-guest-layout>
