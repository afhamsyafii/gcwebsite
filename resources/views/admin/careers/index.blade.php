<x-admin-layout>
<main id="main" class="main">
<div class="pagetitle">
<h1>Careers</h1>
</div>
@include('admin.seo.feedback')
@can('careers.create')<a class="btn btn-primary mb-3" href="{{ route('careers.create') }}">Create vacancy</a>
@endcan
<form class="row g-2 mb-3" method="get">
<div class="col-md-6">
<label for="q">Search vacancies</label>
<input class="form-control" id="q" name="q" maxlength="120" value="{{ request('q') }}">
</div>
<div class="col-md-4">
<label for="status">Vacancy status</label>
<select class="form-select" id="status" name="status">
<option value="">All statuses</option>
@foreach(['open','closed'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>
@endforeach</select>
</div>
<div class="col-md-2 align-self-end">
<button class="btn btn-primary">Filter</button>
</div>
</form>
<div class="card">
<div class="card-body pt-4">
<div class="table-responsive">
<table class="table">
<thead>
<tr>
<th>Job title</th>
<th>Employment / work type</th>
<th>Status</th>
<th>Applications</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
@forelse($career as $job)<tr>
<td>{{ $job->career_title }}</td>
<td>{{ $job->employment_type }} / {{ $job->work_type }}</td>
<td>{{ ucfirst($job->status) }}</td>
<td>
@can('applications.view')<a href="{{ route('admin.applications.index',['career_id'=>$job->id]) }}">{{ $job->applications_count }}</a>
@else — @endcan</td>
<td>
<div class="d-flex gap-2 flex-wrap"><a class="btn btn-outline-secondary btn-sm" href="{{ route('careers.show',$job) }}">Vacancy details</a>
@if($job->status==='open')<a class="btn btn-outline-secondary btn-sm" href="{{ route('frontend.careers.show',$job->slug) }}" target="_blank" rel="noopener">Public job</a>
@endif @can('careers.update')<a class="btn btn-outline-primary btn-sm" href="{{ route('careers.edit',$job) }}">Edit vacancy</a>
@endcan @can('careers.delete')<form method="post" action="{{ route('careers.destroy',$job) }}" onsubmit="return confirm('Delete this empty vacancy? Jobs with applications must be closed instead.')">
@csrf @method('DELETE')<input type="hidden" name="_version" value="{{ \App\Services\Careers\Access::version($job) }}">
<button class="btn btn-outline-danger btn-sm">Delete vacancy</button>
</form>
@endcan</div>
</td>
</tr>
@empty<tr>
<td colspan="5">No vacancies found.</td>
</tr>
@endforelse</tbody>
</table>
</div>{{ $career->links('pagination::bootstrap-5') }}</div>
</div>
</main>
</x-admin-layout>
