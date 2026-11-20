<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>Edit Application</x-slot:title>
</x-admin.page-heading>
@include('admin.seo.feedback')<p>Applied job: <strong>{{ $application->career?->career_title ?? 'Historical vacancy' }}</strong>
</p>
<div class="card">
<div class="card-body pt-4">
<form id="application-edit" method="post" enctype="multipart/form-data" action="{{ route('applications.update',$application->id) }}">
@csrf @method('PUT')<input type="hidden" name="_version" value="{{ old('_version',\App\Services\Careers\Access::version($application)) }}">
<div class="row">
@foreach(['full_name'=>['Full name','text',255],'email'=>['Email','email',254],'phone'=>['Phone','tel',50],'start_date'=>['Expected start date','date',10]] as $field=>$info)<div class="col-md-6 mb-3">
<label class="form-label" for="{{ $field }}">{{ $info[0] }}</label>
<input class="form-control" id="{{ $field }}" name="{{ $field }}" type="{{ $info[1] }}" maxlength="{{ $info[2] }}" value="{{ old($field,$application->$field) }}" @required(in_array($field,['full_name','email']))>
</div>
@endforeach</div>
@foreach(['address'=>['Address',3000],'other'=>['Additional applicant information',5000],'internal_notes'=>['Internal recruitment notes',5000]] as $field=>$info)<div class="mb-3">
<label class="form-label" for="{{ $field }}">{{ $info[0] }}</label>
<textarea class="form-control" id="{{ $field }}" name="{{ $field }}" rows="3" maxlength="{{ $info[1] }}">{{ old($field,$application->$field) }}</textarea>
</div>
@endforeach
<div class="mb-3">
<label class="form-label" for="status">Application status</label>
<select class="form-select" id="status" name="status">
@foreach(array_unique(['pending','approved','rejected','on-hold',$application->status]) as $status)<option @selected(old('status',$application->status)===$status)>{{ $status }}</option>
@endforeach</select>
</div>
<div class="mb-3">
<label class="form-label" for="resume_path">Replace resume</label>
<input class="form-control" id="resume_path" name="resume_path" type="file" accept=".pdf,.doc,.docx">
<div class="form-text">PDF, DOC or non-macro DOCX, maximum 4 MB. Blank retains the original.</div>
</div>
<div class="mb-3">
<label class="form-label" for="additional_doc_path">Replace additional document</label>
<input class="form-control" id="additional_doc_path" name="additional_doc_path" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
<div class="form-text">Approved documents/JPEG/PNG, maximum 4 MB. Combined uploads: 8 MB.</div>
</div>
<button class="btn btn-primary">Update Application</button> <a class="btn btn-secondary" href="{{ route('applications.show',$application->id) }}">Back to details</a>
</form>
</div>
</div>

</x-admin-layout>
