<x-admin-layout>
<main id="main" class="main">
<div class="pagetitle">
<h1>Job Applications</h1>
</div>
@include('admin.seo.feedback')
<form method="get" class="row g-2 mb-3">
<div class="col-md-4">
<label for="q">Search applicant name, email or phone</label>
<input class="form-control" id="q" name="q" maxlength="120" value="{{ request('q') }}">
</div>
<div class="col-md-3">
<label for="career_id">Vacancy</label>
<select class="form-select" id="career_id" name="career_id">
<option value="">All vacancies</option>
@foreach($careers as $career)<option value="{{ $career->id }}" @selected((string)request('career_id')===(string)$career->id)>{{ $career->career_title }}</option>
@endforeach</select>
</div>
<div class="col-md-3">
<label for="status">Application status</label>
<select class="form-select" id="status" name="status">
<option value="">All statuses</option>
@foreach($statuses as $status)<option @selected(request('status')===$status)>{{ $status }}</option>
@endforeach</select>
</div>
<div class="col-md-2 align-self-end">
<button class="btn btn-primary">Filter applications</button>
</div>
</form>
<div class="card">
<div class="card-body pt-4">
<div class="table-responsive">
<table class="table">
<thead>
<tr>
<th>Applicant</th>
<th>Applied job</th>
<th>Submitted</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
@forelse($applications as $application)<tr>
<td>{{ $application->full_name }}</td>
<td>{{ $application->career?->career_title ?? 'Historical vacancy' }}</td>
<td>{{ $application->created_at?->format('j M Y H:i') }}</td>
<td>
@can('applications.update')<form method="post" action="{{ route('applications.updateStatus',$application->id) }}">
@csrf @method('PATCH')<input type="hidden" name="_version" value="{{ \App\Services\Careers\Access::version($application) }}">
<label class="visually-hidden" for="status-{{ $application->id }}">Status for {{ $application->full_name }}</label>
<select class="form-select form-select-sm" id="status-{{ $application->id }}" name="status">
@foreach(array_unique(['pending','approved','rejected','on-hold',$application->status]) as $status)<option @selected($application->status===$status)>{{ $status }}</option>
@endforeach</select>
<button class="btn btn-outline-primary btn-sm mt-1">Save status</button>
</form>
@else {{ $application->status }} @endcan</td>
<td>
<div class="d-flex gap-2 flex-wrap">
<a class="btn btn-outline-primary btn-sm" href="{{ route('applications.show',$application->id) }}">Application details</a>
@can('applications.update')<a class="btn btn-outline-secondary btn-sm" href="{{ route('applications.edit',$application->id) }}">Edit application</a>
@endcan @can('applications.delete')<form method="post" action="{{ route('applications.destroy',$application->id) }}" onsubmit="return confirm('Remove this applicant record and queue private document cleanup?')">
@csrf @method('DELETE')<input type="hidden" name="_version" value="{{ \App\Services\Careers\Access::version($application) }}">
<button class="btn btn-outline-danger btn-sm">Delete application</button>
</form>
@endcan</div>
</td>
</tr>
@empty<tr>
<td colspan="5">No matching applications.</td>
</tr>
@endforelse</tbody>
</table>
</div>{{ $applications->links('pagination::bootstrap-5') }}</div>
</div>
</main>
</x-admin-layout>
