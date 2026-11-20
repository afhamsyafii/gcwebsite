<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>{{ $page->exists ? 'Edit' : 'Create' }} Custom Page</x-slot:title>
</x-admin.page-heading>
    <section class="section"><div class="card"><div class="card-body pt-4">
        @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="post" enctype="multipart/form-data" action="{{ $page->exists ? route('custom.pages.update', $page) : route('custom.pages.store') }}">
            @csrf
            @if($page->exists)@method('PUT')<input type="hidden" name="_content_version" value="{{ old('_content_version', \App\Services\CmsPublishing::version($page)) }}">@endif
            <div class="mb-3"><label for="page_name" class="form-label">Page Name</label><input class="form-control" id="page_name" name="page_name" value="{{ old('page_name', $page->page_name) }}" maxlength="255" required></div>
            <div class="mb-3"><label for="slug" class="form-label">Page URL slug</label><input class="form-control" id="slug" name="slug" value="{{ old('slug', $page->slug) }}" maxlength="255"><div class="form-text">Leave blank to generate a new page URL, or retain the existing URL when editing. An intentional URL change preserves old links through redirects.</div></div>
            <div class="mb-3"><label for="page_group_id" class="form-label">Page Group</label><select class="form-select" id="page_group_id" name="page_group_id"><option value="">Standalone page</option>@foreach($groups as $option)<option value="{{ $option->id }}" @selected((string)old('page_group_id', $page->page_group_id ?? $group?->id)===(string)$option->id)>{{ $option->group_name }}</option>@endforeach</select></div>
            <div class="mb-3"><label for="page_type" class="form-label">Page Type</label><select class="form-select" id="page_type" name="page_type">@foreach(['wysiwyg'=>'WYSIWYG Editor','html'=>'HTML File','static'=>'Static Website ZIP'] as $value=>$label)<option value="{{ $value }}" @selected(old('page_type', $page->page_type ?? 'wysiwyg')===$value)>{{ $label }}</option>@endforeach</select></div>
            <div id="wysiwyg-section" class="mb-3"><label for="content" class="form-label">Page Content</label><textarea id="content" name="page_content" class="form-control tinymce-editor" rows="12">{{ old('page_content', $page->page_content) }}</textarea></div>
            <div id="html-section" class="mb-3"><label for="html_file" class="form-label">{{ $page->exists ? 'Replace HTML file' : 'HTML file' }}</label><input class="form-control" id="html_file" name="html_file" type="file" accept=".html,.htm"><div class="form-text">UTF-8 HTML, maximum 5 MB. Changing to this type requires a file. Leave empty to retain an existing HTML page.</div></div>
            <div id="static-section" class="mb-3"><label for="static_zip" class="form-label">{{ $page->exists ? 'Replace static website ZIP' : 'Static website ZIP' }}</label><input class="form-control" id="static_zip" name="static_zip" type="file" accept=".zip"><div class="form-text">Maximum 50 MB compressed, 100 MB expanded, 1,000 entries and 10 MB per file. Include index.html at the root or inside one wrapper folder. Use relative asset URLs.</div></div>
            <p id="upload-isolation" class="alert alert-info">Uploaded HTML and JavaScript run in an isolated frame. Local CSS, scripts and media are supported; access to your account, forms, external requests and top-level navigation is blocked. WYSIWYG content uses the existing safe formatting rules.</p>
            @can('pages.publish')<input type="hidden" name="is_active" value="0"><div class="form-check mb-3"><input class="form-check-input" id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $page->is_active))><label for="is_active" class="form-check-label">Active / Published</label></div>@else<p class="text-muted">This page will be saved as a draft until a publisher activates it.</p>@endcan
            <button class="btn btn-primary" type="submit">{{ $page->exists ? 'Save changes' : 'Create page' }}</button>
            <a class="btn btn-secondary" href="{{ $group ? route('custom.pages.index', $group) : route('pages.index') }}">Back to pages</a>
        </form>
    </div></div></section>

<script>
(() => { const select=document.getElementById('page_type'); function update(){for(const type of ['wysiwyg','html','static']){const section=document.getElementById(type+'-section');section.hidden=select.value!==type;for(const file of section.querySelectorAll('input[type=file]'))file.disabled=section.hidden;}document.getElementById('upload-isolation').hidden=select.value==='wysiwyg';}select.addEventListener('change',update);update();})();
</script>
</x-admin-layout>
