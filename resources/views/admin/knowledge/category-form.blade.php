<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>{{ $category->exists?'Edit':'Create' }} Category</x-slot:title>
</x-admin.page-heading>
@include('admin.knowledge.navigation')<div class="card">
<div class="card-body pt-4">
<form method="post" enctype="multipart/form-data" action="{{ $category->exists?route('knowledge.admin.categories.update',$category):route('knowledge.admin.categories.store') }}">
@csrf @if($category->exists)@method('PUT')@endif<input type="hidden" name="_version" value="{{ old('_version',$category->version) }}">
@foreach(['name'=>'Category name','slug'=>'Category URL slug','description'=>'Description','icon'=>'Optional Bootstrap icon (bi bi-book)'] as $key=>$label)<div class="mb-3">
<label class="form-label" for="{{ $key }}">{{ $label }}</label>
<input class="form-control" id="{{ $key }}" name="{{ $key }}" value="{{ old($key,$category->$key) }}" @required($key==='name')>
</div>
@endforeach
<div class="mb-3">
<label class="form-label" for="parent_id">Parent category</label>
<select class="form-select" id="parent_id" name="parent_id">
<option value="">Root category</option>
@foreach($parents as $parent)<option value="{{ $parent->id }}" @selected((string)old('parent_id',$category->parent_id)===(string)$parent->id)>{{ $parent->name }}</option>
@endforeach</select>
</div>
<input type="hidden" name="is_visible" value="0">
<div class="form-check mb-3">
<input class="form-check-input" type="checkbox" id="is_visible" name="is_visible" value="1" @checked(old('is_visible',$category->is_visible))>
<label class="form-check-label" for="is_visible">Visible category</label>
</div>
<div class="mb-3">
<label class="form-label" for="sort_order">Display order</label>
<input type="number" class="form-control" id="sort_order" name="sort_order" min="0" max="100000" value="{{ old('sort_order',$category->sort_order) }}" required>
</div>
@can('knowledge.media')<div class="mb-3">
<label class="form-label" for="featured_image">New / replacement category image (5 MB)</label>
<x-admin.upload-input id="featured_image" name="featured_image" policy="knowledge-category" error-name="{{ $errors->has('featured_image') ? 'featured_image' : 'media' }}"/>
</div>
@endcan
<p>Maximum three levels, with no cycles. Changes affecting approved articles or FAQs require their publishing permissions. Categories containing any retained content cannot be deleted.</p>
<button class="btn btn-primary">Save category</button>
</form>
</div>
</div>

</x-admin-layout>
