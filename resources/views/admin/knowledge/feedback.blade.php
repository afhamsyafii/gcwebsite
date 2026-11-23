<x-admin-layout>
<x-admin.page-heading description="Review feedback submitted on articles and FAQs.">
    <x-slot:title>Feedback Management</x-slot:title>
</x-admin.page-heading>
@include('admin.knowledge.navigation')
<p>Filtered feedback: {{ $summary['helpful'] }} helpful; {{ $summary['not_helpful'] }} not helpful.</p><form method="get" class="row g-2 mb-3 admin-filter-toolbar">
<div class="col-sm-3">
<label class="form-label" for="type">Content type</label>
<select class="form-select" id="type" name="type">
<option value="">All content</option>
@foreach(['article','faq'] as $type)<option @selected(request('type')===$type)>{{ $type }}</option>
@endforeach</select>
</div>
<div class="col-sm-3">
<label class="form-label" for="record">Record ID</label>
<input type="number" class="form-control" min="1" id="record" name="record" value="{{ request('record') }}">
</div>
<div class="col-sm-3">
<label class="form-label" for="helpful">Feedback type</label>
<select class="form-select" id="helpful" name="helpful">
<option value="">All feedback</option>
<option value="1" @selected(request('helpful')==='1')>Helpful</option>
<option value="0" @selected(request('helpful')==='0')>Not helpful</option>
</select>
</div>
<div class="col-sm-3 d-flex align-items-end">
<button class="btn btn-primary">Filter feedback</button>
</div>
</form>
<div class="card">
<div class="card-body pt-4">
<x-admin.table-region label="Feedback Management">
<table class="table">
<thead>
<tr>
<th scope="col">Content</th>
<th scope="col">Helpful</th>
<th scope="col">Private reason</th>
<th scope="col">Time</th>
<th scope="col">Action</th>
</tr>
</thead>
<tbody>
@forelse($feedback as $item)<tr>
<td>{{ $item->article_id?'Article #'.$item->article_id:'FAQ #'.$item->faq_id }}</td>
<td>{{ $item->helpful?'Yes':'No' }}</td>
<td class="text-break">{{ $item->reason }}</td>
<td>{{ $item->created_at }}</td>
<td>
<form method="post" action="{{ route('knowledge.admin.feedback.destroy',$item) }}">
@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove feedback</button>
</form>
</td>
</tr>
@empty<tr>
<td colspan="5">No visitor feedback matches.</td>
</tr>
@endforelse</tbody>
</table>
</x-admin.table-region>{{ $feedback->links('pagination::bootstrap-5') }}</div>
</div>

</x-admin-layout>
