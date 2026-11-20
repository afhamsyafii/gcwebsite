<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>{{ $faq?'FAQ Management':'Knowledge Articles' }}</x-slot:title>
</x-admin.page-heading>
@include('admin.knowledge.navigation')
<form method="get" class="row g-2 mb-3 admin-filter-toolbar">
<div class="col-md-5">
<label class="form-label" for="q">Search title</label>
<input class="form-control" id="q" name="q" maxlength="120" value="{{ request('q') }}">
</div>
<div class="col-md-3">
<label class="form-label" for="status">Publication status</label>
<select class="form-select" id="status" name="status">
<option value="">All statuses</option>
@foreach(['draft','published','scheduled','archived'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>
@endforeach</select>
</div>
<div class="col-md-3">
<label class="form-label" for="category">Category</label>
<select class="form-select" id="category" name="category">
<option value="">All categories</option>
@foreach($categories as $c)<option value="{{ $c->id }}" @selected((string)request('category')===(string)$c->id)>{{ $c->name }}</option>
@endforeach</select>
</div>
<div class="col-md-1 d-flex align-items-end">
<button class="btn btn-primary">Filter</button>
</div>
</form>
<div class="card">
<div class="card-body pt-4">
<x-admin.table-region label="Records">
<table class="table">
<thead>
<tr>
<th scope="col">Title</th>
<th scope="col">Category</th>
<th scope="col">Status / time</th>
<th scope="col">Order</th>
<th scope="col">Actions</th>
</tr>
</thead>
<tbody>
@forelse($records as $record)<tr>
<td>{{ $faq?$record->question:$record->title }} @if($record->is_featured)<span class="badge text-bg-primary">Featured</span>
@endif</td>
<td>{{ $record->category?->name }}</td>
<td>{{ ucfirst($record->status) }} @if($record->trashed())<span class="badge text-bg-secondary">Deleted / retained</span>
@endif<br>
<small>{{ $record->published_at?->format('d M Y H:i') }} {{ config('app.timezone') }}</small>
</td>
<td>{{ $record->sort_order }}</td>
<td>
<div class="d-flex flex-wrap gap-2">
@unless($record->trashed())@if(auth()->user()->can(($faq?'faqs':'knowledge').'.update') && (!in_array($record->status,['published','scheduled'])||auth()->user()->can(($faq?'faqs':'knowledge').'.publish')))<a class="btn btn-sm btn-outline-primary" href="{{ route($base.'.edit',$record) }}">Edit</a>
@endif<a class="btn btn-sm btn-outline-secondary" href="{{ route($base.'.preview',$record) }}" target="_blank" rel="noopener">Preview</a>
@if(auth()->user()->can(($faq?'faqs':'knowledge').'.delete')&&(!in_array($record->status,['published','scheduled'])||auth()->user()->can(($faq?'faqs':'knowledge').'.publish')))<form method="post" action="{{ route($base.'.destroy',$record) }}" onsubmit="return confirm('Archive and remove public access while retaining history?')">
@csrf @method('DELETE')<input type="hidden" name="_version" value="{{ $record->version }}">
<button class="btn btn-sm btn-outline-danger">Archive</button>
</form>
@endif @endunless</div>
</td>
</tr>
@empty<tr>
<td colspan="5">No matching content. Create a draft to begin.</td>
</tr>
@endforelse
</tbody>
</table>
</x-admin.table-region>{{ $records->links('pagination::bootstrap-5') }}</div>
</div>

</x-admin-layout>
