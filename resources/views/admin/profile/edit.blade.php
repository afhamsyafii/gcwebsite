<x-admin-layout>
@php($passwordTab = $errors->updatePassword->any() || session('status') === 'password-updated')
<x-admin.page-heading description="Update your personal details, profile photo and password.">
    <x-slot:title>{{ __('Profile') }}</x-slot:title>
</x-admin.page-heading>
<p><a href="{{ route('account.security') }}">Account security and activity</a></p>
@if($user->pending_email)<div class="alert alert-info">Awaiting verification of {{ $user->pending_email }}. Your current address remains unchanged.</div>@endif
@include('admin.users.partials.feedback')
<section class="section profile">
  <div class="row">
    <div class="col-xl-4">

      <div class="card">
        <div class="card-body profile-card pt-4 d-flex flex-column align-items-center">

          <x-staff-avatar :user="$user"/>
          <h2>{{ $user->name }}</h2>
          
        </div>
      </div>

    </div>

    <div class="col-xl-8">

      <div class="card">
        <div class="card-body pt-3">
          <!-- Bordered Tabs -->
          <ul class="nav nav-tabs" role="tablist" aria-label="Profile settings">

            <li class="nav-item" role="presentation">
              <button type="button" @class(['nav-link', 'active' => !$passwordTab]) data-bs-toggle="tab" data-bs-target="#profile-edit" id="profile-edit-tab" role="tab" aria-controls="profile-edit" aria-selected="{{ $passwordTab ? 'false' : 'true' }}">Edit Profile</button>
            </li>

            <li class="nav-item" role="presentation">
              <button type="button" @class(['nav-link', 'active' => $passwordTab]) data-bs-toggle="tab" data-bs-target="#profile-change-password" id="profile-password-tab" role="tab" aria-controls="profile-change-password" aria-selected="{{ $passwordTab ? 'true' : 'false' }}">Change Password</button>
            </li>

          </ul>
          <div class="tab-content pt-2">

            <div @class(['tab-pane fade profile-edit pt-3', 'show active' => !$passwordTab]) id="profile-edit" role="tabpanel" aria-labelledby="profile-edit-tab">

                <form id="send-verification" method="post" action="{{ route('verification.send') }}">
                    @csrf
                </form>

              <!-- Profile Edit Form -->
              <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('patch')

                <div class="row mb-3">
                    <label for="profileImage" class="col-md-4 col-lg-3 col-form-label">Profile Image</label>
                    <div class="col-md-8 col-lg-9">
                        <x-staff-avatar :user="$user" :size="80"/>
                        <div class="pt-2">
                            <input type="file" id="profileImage" name="profile_image" class="form-control mt-2" accept="image/jpeg,image/png,image/gif,image/webp">
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <label for="name" class="col-md-4 col-lg-3 col-form-label">Full Name</label>
                    <div class="col-md-8 col-lg-9">
                        <input name="name" type="text" class="form-control" id="name" value="{{ old('name', $user->name) }}" required>
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>
                </div>

                <div class="row mb-3">
                    <label for="email" class="col-md-4 col-lg-3 col-form-label">Email</label>
                    <div class="col-md-8 col-lg-9">
                        <input name="email" type="email" class="form-control" id="email" value="{{ old('email', $user->pending_email ?? $user->email) }}" required>
                        <x-input-error class="mt-2" :messages="$errors->get('email')" />
                    </div>
                </div>

                <div class="row mb-3"><label for="profile-phone" class="col-md-4 col-lg-3 col-form-label">Phone</label><div class="col-md-8 col-lg-9"><input class="form-control" id="profile-phone" name="phone" value="{{ old('phone',$user->phone) }}" maxlength="32" type="tel"></div></div>
                <div class="row mb-3"><div class="col-md-8 offset-md-4"><label><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label><p class="small text-muted">JPEG, PNG, GIF or WebP, maximum 2 MB.</p></div></div>
                <div class="text-center">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    @if (session('status') === 'profile-updated')
                        <p class="mt-2 text-success small">Profile updated successfully.</p>
                    @endif
                </div>
            </form>


            </div>

            <div @class(['tab-pane fade pt-3', 'show active' => $passwordTab]) id="profile-change-password" role="tabpanel" aria-labelledby="profile-password-tab">
              <!-- Change Password Form -->
              <form method="post" action="{{ route('password.update') }}">
                @csrf
                @method('put')

                <div class="row mb-3">
                  <label for="update_password_current_password" class="col-md-4 col-lg-3 col-form-label">Current Password</label>
                  <div class="col-md-8 col-lg-9">
                    <input name="current_password" type="password" class="form-control" id="update_password_current_password" autocomplete="current-password">
                    <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
                  </div>
                </div>

                <div class="row mb-3">
                  <label for="update_password_password" class="col-md-4 col-lg-3 col-form-label">New Password</label>
                  <div class="col-md-8 col-lg-9">
                    <input name="password" type="password" class="form-control" id="update_password_password" autocomplete="new-password">
                    <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
                  </div>
                </div>

                <div class="row mb-3">
                  <label for="update_password_password_confirmation" class="col-md-4 col-lg-3 col-form-label">Re-enter New Password</label>
                  <div class="col-md-8 col-lg-9">
                    <input name="password_confirmation" type="password" class="form-control" id="update_password_password_confirmation" autocomplete="new-password">
                    <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
                  </div>
                </div>

                <div class="text-center">
                    <button type="submit" class="btn btn-primary">Change Password</button>

                    @if (session('status') === 'password-updated')
                        <p
                            x-data="{ show: true }"
                            x-show="show"
                            x-transition
                            x-init="setTimeout(() => show = false, 2000)"
                            class="text-sm text-gray-600 dark:text-gray-400"
                        >{{ __('Saved.') }}</p>
                    @endif
                </div>
              </form><!-- End Change Password Form -->

            </div>

            
          </div><!-- End Bordered Tabs -->

        </div>

      </div>

    </div>
  </div>
</section>


</x-admin-layout>
