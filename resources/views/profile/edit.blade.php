<x-app-layout>
    <div class="max-w-7xl mx-auto p-6 space-y-6">
        @include('admin.profile.partials.update-profile-information-form')
        @include('admin.profile.partials.update-password-form')
        @include('admin.profile.partials.delete-user-form')
    </div>
</x-app-layout>
