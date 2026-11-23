<x-admin-layout>
<x-admin.page-heading description="Organize articles and FAQs into categories.">
    <x-slot:title>Article Categories</x-slot:title>
</x-admin.page-heading>
@include('admin.knowledge.navigation')<a class="btn btn-primary mb-3" href="{{ route('knowledge.admin.categories.create') }}">Create category</a>
<form method="get" class="d-flex gap-2 mb-3 admin-filter-toolbar">
<label class="visually-hidden" for="q">Search categories</label>
<input class="form-control" name="q" id="q" value="{{ request('q') }}" maxlength="120">
<button class="btn btn-outline-primary">Search</button>
</form>
<div class="card">
<div class="card-body pt-4">
<x-admin.table-region label="Article Categories">
<table class="table">
<thead>
<tr>
<th scope="col">Name</th>
<th scope="col">Parent</th>
<th scope="col">Visibility</th>
<th scope="col">Articles / FAQs</th>
<th scope="col">Actions</th>
</tr>
</thead>
<tbody>
@forelse($categories as $category)<tr>
<td>{{ $category->name }}</td>
<td>{{ $category->parent?->name??'Root' }}</td>
<td>{{ $category->is_visible?'Visible':'Hidden' }}</td>
<td>{{ $category->articles_count }} / {{ $category->faqs_count }}</td>
<td>
<a class="btn btn-outline-primary btn-sm" href="{{ route('knowledge.admin.categories.edit',$category) }}">Edit category</a>
<form class="d-inline" method="post" action="{{ route('knowledge.admin.categories.destroy',$category) }}" onsubmit="return confirm('Delete this empty category?')">
@csrf @method('DELETE')<input type="hidden" name="_version" value="{{ $category->version }}">
<button class="btn btn-outline-danger btn-sm">Delete category</button>
</form>
</td>
</tr>
@empty<tr>
<td colspan="5">No categories yet.</td>
</tr>
@endforelse</tbody>
</table>
</x-admin.table-region>{{ $categories->links('pagination::bootstrap-5') }}</div>
</div>

</x-admin-layout>
