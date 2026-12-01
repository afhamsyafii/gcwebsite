<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>{{ $record->exists?'Edit':'Create' }} {{ $faq?'FAQ':'Article' }}</x-slot:title>
</x-admin.page-heading>
@include('admin.knowledge.navigation')
<form method="post" enctype="multipart/form-data" action="{{ $record->exists?route($base.'.update',$record):route($base.'.store') }}">
@csrf @if($record->exists)@method('PUT')@endif<input type="hidden" name="_version" value="{{ old('_version',$record->version) }}">
<div class="card">
<div class="card-body pt-4">
@php $titleField=$faq?'question':'title';$bodyField=$faq?'answer':'content'; @endphp
<div class="mb-3">
<label class="form-label" for="title">{{ $faq?'Question':'Article title' }}</label>
<input class="form-control" id="title" name="{{ $titleField }}" maxlength="255" value="{{ old($titleField,$record->$titleField) }}" required>
</div>
<div class="mb-3">
<label class="form-label" for="slug">URL slug</label>
<input class="form-control" id="slug" name="slug" maxlength="180" value="{{ old('slug',$record->slug) }}">
<div class="form-text">Blank creates a slug for new content; existing slugs stay unchanged on unrelated edits. Intentional changes require updating external links.</div>
</div>
<div class="mb-3">
<label class="form-label" for="category_id">Article / FAQ category</label>
<select class="form-select" id="category_id" name="category_id" required>
<option value="">Choose category</option>
@foreach($categories as $c)<option value="{{ $c->id }}" @selected((string)old('category_id',$record->category_id)===(string)$c->id)>{{ $c->name }}{{ $c->is_visible?'':' (hidden)' }}</option>
@endforeach</select>
</div>
@if(!$faq)<div class="mb-3">
<label class="form-label" for="excerpt">Excerpt</label>
<textarea class="form-control" id="excerpt" name="excerpt" maxlength="1500" required>{{ old('excerpt',$record->excerpt) }}</textarea>
</div>
@endif
<div class="mb-3">
<label class="form-label" for="content">{{ $faq?'Rich-text answer':'Article content' }}</label>
<textarea class="form-control tinymce-editor" id="content" name="{{ $bodyField }}" rows="14" required>{{ old($bodyField,$record->$bodyField) }}</textarea>
<div class="form-text">Use approved headings, lists, links, images, tables and code blocks. Scripts, iframes and editor-authored templates never execute. Upload an image, save, then paste its media URL into the editor's image dialog.</div>
</div>
<div class="mb-3">
<label class="form-label" for="keywords">Search keywords</label>
<input class="form-control" id="keywords" name="keywords" maxlength="500" value="{{ old('keywords',$record->keywords) }}">
</div>
<div class="row">
<div class="col-sm-6 mb-3">
<label class="form-label" for="status">Status</label>
<select class="form-select" id="status" name="status">
@foreach(['draft','published','scheduled','archived'] as $status)@if(!in_array($status,['published','scheduled'])||auth()->user()->can(($faq?'faqs':'knowledge').'.publish'))<option @selected(old('status',$record->status)===$status)>{{ $status }}</option>
@endif @endforeach</select>
</div>
<div class="col-sm-6 mb-3">
<label class="form-label" for="published_at">Publication time ({{ config('app.timezone') }})</label>
<input type="datetime-local" class="form-control" id="published_at" name="published_at" value="{{ old('published_at',$record->published_at?->format('Y-m-d\TH:i')) }}">
<div class="form-text">Scheduled content stays private until this time. Future-dated published content also stays private.</div>
</div>
</div>
@foreach(['is_public'=>'Publicly accessible when published','is_featured'=>'Featured']+($faq?[]:['is_technical'=>'Technical article']) as $key=>$label)<input type="hidden" name="{{ $key }}" value="0">
<div class="form-check mb-3">
<input class="form-check-input" type="checkbox" name="{{ $key }}" id="{{ $key }}" value="1" @checked(old($key,$record->$key))>
<label class="form-check-label" for="{{ $key }}">{{ $label }}</label>
</div>
@endforeach
<div class="mb-3">
<label class="form-label" for="sort_order">Display order</label>
<input type="number" min="0" max="100000" class="form-control" id="sort_order" name="sort_order" value="{{ old('sort_order',$record->sort_order) }}" required>
</div>
@if(!$faq)<div class="mb-3">
<label class="form-label" for="image_alt">Featured image alternative text</label>
<input class="form-control" id="image_alt" name="image_alt" maxlength="255" value="{{ old('image_alt',$record->image_alt) }}">
</div>
@else<div class="mb-3">
<label class="form-label" for="service_id">Optional business service</label>
<select class="form-select" id="service_id" name="service_id">
<option value="">No service association</option>
@foreach($services as $service)<option value="{{ $service->id }}" @selected((string)old('service_id',$record->service_id)===(string)$service->id)>{{ $service->service_title }}</option>
@endforeach</select>
</div>
@endif
<div class="mb-3">
<label class="form-label" for="article_ids">Related articles</label>
<select class="form-select" id="article_ids" name="article_ids[]" multiple>
@foreach($articles as $id=>$label)<option value="{{ $id }}" @selected(in_array($id,old('article_ids',$articleIds)))>{{ $label }}</option>
@endforeach</select>
</div>
@if(!$faq)<div class="mb-3">
<label class="form-label" for="faq_ids">Related FAQs</label>
<select class="form-select" id="faq_ids" name="faq_ids[]" multiple>
@foreach($faqOptions as $id=>$label)<option value="{{ $id }}" @selected(in_array($id,old('faq_ids',$faqIds)))>{{ $label }}</option>
@endforeach</select>
</div>
@endif
@can('knowledge.media')@unless($faq)<div class="mb-3">
<label class="form-label" for="featured_image">New / replacement featured image (5 MB)</label>
<x-admin.upload-input id="featured_image" name="featured_image" policy="knowledge-featured" error-name="{{ $errors->has('featured_image') ? 'featured_image' : 'media' }}"/>
</div>
@endunless<div class="mb-3">
<label class="form-label" for="documents">Images or document attachments (five / 30 MB combined)</label>
<x-admin.upload-input id="documents" name="documents[]" policy="knowledge-attachments" :multiple="true"
    :error-name="$errors->has('documents') ? 'documents' : ($errors->has('documents.*') ? 'documents.*' : 'media')"/>
</div>
<input type="hidden" name="restricted_documents" value="0">
<div class="form-check mb-3">
<input class="form-check-input" type="checkbox" id="restricted_documents" name="restricted_documents" value="1" @checked(old('restricted_documents',false))>
<label class="form-check-label" for="restricted_documents">Keep these attachments restricted to authorized administrators</label>
</div>
@endcan
@if($record->exists && auth()->user()->can('settings.update') && app(\App\Services\Seo\ContentCatalog::class)->isRenderable($record))
<p><a href="{{ route('seo.edit',($faq?'faq:':'knowledge_article:').$record->id) }}">Edit SEO for this published content</a></p>
@endif
<p class="form-text">Title/excerpt are SEO defaults. Authorized SEO managers can customize metadata and structured data for eligible published records in SEO Management.</p>
<button class="btn btn-primary">Save {{ $faq?'FAQ':'article' }}</button>
@if($record->exists && auth()->user()->can(($faq?'faqs':'knowledge').'.view')) <a class="btn btn-secondary" href="{{ route($base.'.preview',$record) }}" target="_blank" rel="noopener">Preview saved content</a>
@endif
</div>
</div>
</form>
@if($record->exists)@can('knowledge.media')<div class="card">
<div class="card-body pt-4">
<h2 class="h5">Private media</h2>
<x-admin.table-region label="Records">
<table class="table">
<thead>
<tr>
<th scope="col">File</th>
<th scope="col">Role / access</th>
<th scope="col">URL for rich text</th>
<th scope="col">Action</th>
</tr>
</thead>
<tbody>
@foreach($record->assets()->get() as $asset)<tr>
<td>{{ $asset->original_name }}</td>
<td>{{ $asset->role }} / {{ $asset->is_restricted?'Restricted':'Owner publication rules' }} / {{ $asset->is_active?'Active':'Inactive' }}</td>
<td>
<code>/knowledge-center/media/{{ $asset->id }}</code>
</td>
<td>
@if($asset->is_active)<a class="btn btn-outline-primary btn-sm" href="{{ route('knowledge.admin.assets.show',$asset) }}" target="_blank" rel="noopener">Admin preview</a>
<form class="d-inline" method="post" action="{{ route('knowledge.admin.assets.destroy',$asset) }}">
@csrf @method('DELETE')<input type="hidden" name="_version" value="{{ $record->version }}">
<button class="btn btn-outline-danger btn-sm">Deactivate media</button>
</form>
@endif</td>
</tr>
@endforeach</tbody>
</table>
</x-admin.table-region>
</div>
</div>
@endcan @endif

</x-admin-layout>
