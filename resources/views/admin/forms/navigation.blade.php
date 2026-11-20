<nav class="admin-module-nav" aria-label="Custom Forms">
    @can('forms.view')<a href="{{ route('forms.index') }}" @if(request()->routeIs('forms.index', 'forms.edit')) aria-current="location" @endif>Forms</a>@endcan
    @can('submissions.view')<a href="{{ route('forms.submissions.index') }}" @if(request()->routeIs('forms.submissions.*')) aria-current="location" @endif>Submissions</a>@endcan
    @can('recaptcha.manage')<a href="{{ route('forms.security') }}" @if(request()->routeIs('forms.security')) aria-current="page" @endif>reCAPTCHA settings</a>@endcan
    @can('forms.create')
        @unless(request()->routeIs('forms.create'))<a class="btn btn-primary btn-sm mb-1" href="{{ route('forms.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Create form</a>@endunless
    @endcan
</nav>
<x-admin.feedback/>
