<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Custom Forms">
@can('forms.view')<a class="btn btn-outline-primary btn-sm" href="{{ route('forms.index') }}">Forms</a>@endcan
@can('forms.create')<a class="btn btn-primary btn-sm" href="{{ route('forms.create') }}">Create form</a>@endcan
@can('submissions.view')<a class="btn btn-outline-primary btn-sm" href="{{ route('forms.submissions.index') }}">Submissions</a>@endcan
@can('recaptcha.manage')<a class="btn btn-outline-secondary btn-sm" href="{{ route('forms.security') }}">reCAPTCHA settings</a>@endcan
</nav>
@include('admin.seo.feedback')
