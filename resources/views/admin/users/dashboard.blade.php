<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>Staff Dashboard</x-slot:title>
    <x-slot:intro><p class="text-muted">Account access and invitation overview.</p></x-slot:intro>
</x-admin.page-heading>
@include('admin.users.partials.navigation') @include('admin.users.partials.feedback')
<div class="row">@foreach(['Staff accounts'=>$total,'Active accounts'=>$active,'Suspended accounts'=>$suspended,'Pending invitations'=>$pending] as $label=>$count)<div class="col-sm-6 col-xl-3"><div class="card"><div class="card-body pt-4"><h2 class="h6 text-muted">{{ $label }}</h2><p class="display-6 mb-0">{{ $count }}</p></div></div></div>@endforeach</div>
<div class="card"><div class="card-body pt-4"><h2 class="h5">Manage access with confidence</h2><p>Account status controls sign-in. Roles control CMS permissions. An invitation remains pending until its owner sets a password; it is not an active account.</p><a href="{{ route('users.index') }}" class="btn btn-primary">Manage staff accounts</a></div></div>
</x-admin-layout>
