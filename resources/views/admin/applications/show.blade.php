<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>Application Details</x-slot:title>
</x-admin.page-heading>
@include('admin.seo.feedback')<div class="mb-3">
<a class="btn btn-secondary" href="{{ route('admin.applications.index') }}">Back to applications</a>
@can('applications.update') <a class="btn btn-primary" href="{{ route('applications.edit',$application->id) }}">Edit application</a>
@endcan</div>
<div class="row">
<div class="col-lg-8">
<div class="card">
<div class="card-body pt-4">
<h2 class="h5">{{ $application->career?->career_title ?? 'Historical vacancy' }}</h2>
<dl class="row">
@foreach(['full_name'=>'Full name','email'=>'Email','phone'=>'Phone','address'=>'Address','start_date'=>'Expected start date','status'=>'Status','other'=>'Additional information','internal_notes'=>'Internal recruitment notes'] as $field=>$label)<dt class="col-sm-4">{{ $label }}</dt>
<dd class="col-sm-8" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $application->$field ?: '—' }}</dd>
@endforeach<dt class="col-sm-4">Submitted</dt>
<dd class="col-sm-8">{{ $application->created_at?->format('j M Y H:i') }}</dd>
<dt class="col-sm-4">Confirmation reference</dt>
<dd class="col-sm-8" style="overflow-wrap:anywhere">{{ $application->receipt?->public_reference ?? 'Legacy application' }}</dd>
</dl>
</div>
</div>
</div>
<div class="col-lg-4">
<div class="card">
<div class="card-body pt-4">
<h2 class="h5">Private documents</h2>
@can('applications.download')@if($application->resume_path)<a class="btn btn-outline-primary w-100 mb-3" href="{{ route('applications.document',[$application,'resume']) }}">View Resume</a>
@endif @if($application->additional_doc_path)<a class="btn btn-outline-primary w-100" href="{{ route('applications.document',[$application,'additional']) }}">View Additional Document</a>
@endif @else<p>Document download permission is required.</p>
@endcan</div>
</div>
</div>
</div>

</x-admin-layout>
