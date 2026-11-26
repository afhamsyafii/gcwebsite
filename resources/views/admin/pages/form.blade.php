<x-admin-layout>
    <x-admin.page-heading>
        <x-slot:title>{{ $page->exists ? 'Edit' : 'Create' }} Custom Page</x-slot:title>
    </x-admin.page-heading>
    @php
        $type = old('page_type', $page->page_type);
        $width = old('content_width', $page->content_width ?? 'contained');
        $metadata = $page->upload_metadata;
        $published = $page->exists && $page->is_active;
        $back = $group ? route('custom.pages.index', $group) : route('pages.index');
    @endphp
    <section class="section">
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <p class="mb-2">Check the following fields and choose any replacement file again.</p>
                <ul class="mb-0">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif
        <form method="post" enctype="multipart/form-data" data-custom-page-form
            data-original-type="{{ $page->exists ? $page->page_type : '' }}" data-original-slug="{{ $page->slug }}"
            action="{{ $page->exists ? route('custom.pages.update', $page) : route('custom.pages.store') }}">
            @csrf
            @if($page->exists)
                @method('PUT')
                <input type="hidden" name="_content_version" value="{{ old('_content_version', \App\Services\CmsPublishing::version($page)) }}">
            @endif
            <section class="card mb-3" aria-labelledby="page-information">
                <div class="card-body">
                    <h2 class="h5 mb-3" id="page-information">Page information</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="page_name" class="form-label">Page name</label>
                            <input class="form-control" id="page_name" name="page_name" value="{{ old('page_name', $page->page_name) }}" maxlength="255" required>
                        </div>
                        <div class="col-md-6">
                            <label for="page_group_id" class="form-label">Page group</label>
                            <select class="form-select" id="page_group_id" name="page_group_id">
                                <option value="">Standalone page</option>
                                @foreach($groups as $option)
                                    <option value="{{ $option->id }}" data-slug="{{ $option->slug }}" @selected((string) old('page_group_id', $page->page_group_id ?? $group?->id) === (string) $option->id)>{{ $option->group_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="slug" class="form-label">URL slug</label>
                            <input class="form-control" id="slug" name="slug" value="{{ old('slug', $page->slug) }}" maxlength="255" aria-describedby="slug-help">
                            <div class="form-text" id="slug-help">Leave blank to generate a slug on creation or keep the current slug on edit. Existing URLs redirect after a rename.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="page-url" class="form-label">Frontend URL</label>
                            <output class="form-control text-break" id="page-url" for="page_name slug page_group_id">{{ $page->exists ? $page->full_url : '/pages/' }}</output>
                            <div class="form-text">Automatically generated slugs are approximate until the page is saved. The URL becomes public when the page is published.</div>
                        </div>
                    </div>
                </div>
            </section>
            <section class="card mb-3" aria-labelledby="page-type-title">
                <div class="card-body">
                    <h2 class="h5 mb-3" id="page-type-title">Page type</h2>
                    <label class="form-label" for="page_type">Choose a content type</label>
                    <select class="form-select" id="page_type" name="page_type" aria-describedby="page-type-description">
                        @foreach(['wysiwyg' => 'WYSIWYG Editor', 'html' => 'HTML File', 'static' => 'ZIP Website Package'] as $value => $label)
                            <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="form-text" id="page-type-description">
                        <span data-type-description="wysiwyg">Rich text and published CMS blocks between the site breadcrumb and consultation section.</span>
                        <span data-type-description="html">One self-contained HTML document between the website header and footer.</span>
                        <span data-type-description="static">An isolated full-width website package with its own local resources between the website header and footer.</span>
                    </div>
                    @if($page->exists)
                        <p class="alert alert-warning mt-3 mb-0" data-page-type-warning hidden role="status">Saving a different page type replaces the current content. Choose a valid file when switching to an upload type.</p>
                    @endif
                </div>
            </section>
            <section class="card mb-3" aria-labelledby="page-content-title">
                <div class="card-body">
                    <h2 class="h5 mb-3" id="page-content-title">Content</h2>
                    <fieldset data-page-content="wysiwyg">
                        <div class="mb-3">
                            <label class="form-label" for="content_width">Content width</label>
                            <select class="form-select" id="content_width" name="content_width">
                                <option value="contained" @selected($width === 'contained')>Contained</option>
                                <option value="wide" @selected($width === 'wide')>Wide</option>
                            </select>
                        </div>
                        <label for="content" class="form-label">Page content</label>
                        <textarea id="content" name="page_content" class="form-control" rows="12" data-custom-page-editor
                            data-content-styles="{{ asset('css/custom-page-content.css') }}">{{ app(\App\Support\CmsHtml::class)->cleanPage(old('page_content', $page->page_content)) }}</textarea>
                        <div class="form-text">Use the image dialog to choose existing public media or enter a public image URL. Put each form or FAQ marker in its own plain paragraph.</div>
                        <script type="application/json" id="custom-page-media">{!! $media->toJson(JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
                    </fieldset>
                    @foreach(['html' => ['html_file', 'HTML file', '.html,.htm'], 'static' => ['static_zip', 'ZIP website package', '.zip']] as $uploadType => [$field, $label, $accept])
                        <fieldset data-page-content="{{ $uploadType }}">
                            @if($page->file_path && $page->page_type === $uploadType)
                                <div class="alert alert-light border">
                                    <p class="mb-1"><strong>Uploaded file</strong></p>
                                    @if($metadata)
                                        <p class="mb-1 text-break">{{ $metadata['original_filename'] ?? 'Original filename unavailable' }} · {{ number_format($metadata['file_size'] / 1024, 1) }} KB</p>
                                        @if($uploadType === 'static')
                                            <p class="mb-0">Validated · {{ $metadata['file_count'] }} {{ Str::plural('file', $metadata['file_count']) }} · Entry document <code>{{ $metadata['entry_file'] }}</code></p>
                                        @endif
                                    @else
                                        <p class="mb-0">Upload details are unavailable for this file.</p>
                                    @endif
                                </div>
                            @endif
                            <label for="{{ $field }}" class="form-label">{{ $page->file_path && $page->page_type === $uploadType ? 'Replace '.strtolower($label) : $label }}</label>
                            <input class="form-control" id="{{ $field }}" name="{{ $field }}" type="file" accept="{{ $accept }}" aria-describedby="{{ $field }}-help">
                            <div class="form-text" id="{{ $field }}-help">
                                @if($uploadType === 'html')
                                    UTF-8 HTML or HTM, up to 5 MB. Include supported styles and scripts in the document.
                                @else
                                    Up to 50 MB compressed, 100 MB expanded, 1,000 entries and 10 MB per file. Place <code>index.html</code> at the root or inside one wrapper folder.
                                @endif
                                Leave the field empty to keep the existing upload of this type.
                            </div>
                            @if($uploadType === 'static')
                                <details class="mt-3">
                                    <summary>Example package structure</summary>
                                    <pre class="mb-0 mt-2">index.html
css/site.css
js/site.js
images/hero.webp
fonts/custom.woff2</pre>
                                </details>
                            @endif
                            <p class="form-text mb-0 mt-3">Use relative URLs for package resources. Scripts run in a sandbox. Network requests and form submissions are disabled.</p>
                        </fieldset>
                    @endforeach
                </div>
            </section>
            <section class="card" aria-labelledby="page-publishing">
                <div class="card-body">
                    <h2 class="h5 mb-2" id="page-publishing">Preview and publishing</h2>
                    <p class="text-muted">
                        {{ $published ? 'Published' : 'Draft' }}. Frontend preview shows the last saved version.
                        @cannot('pages.publish') Changes are saved as a draft. @endcannot
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        @if($published)
                            <button class="btn btn-primary" type="submit" name="is_active" value="1">Update published page</button>
                            <button class="btn btn-outline-secondary" type="submit" name="is_active" value="0">Unpublish to draft</button>
                            <a class="btn btn-outline-secondary" href="{{ $page->full_url }}" target="_blank" rel="noopener">View published page</a>
                        @else
                            <button class="btn btn-outline-primary" type="submit">Save draft</button>
                            @can('pages.view')
                                <button class="btn btn-outline-primary" type="submit" name="after_save" value="preview">Save draft and preview</button>
                            @endcan
                            @can('pages.publish')
                                <button class="btn btn-primary" type="submit" name="is_active" value="1">Publish page</button>
                            @endcan
                        @endif
                        @if($page->exists && Gate::allows('pages.view'))
                            <a class="btn btn-outline-secondary" href="{{ route('custom.pages.preview', $page) }}" target="_blank" rel="noopener">Preview saved page</a>
                        @endif
                        <a class="btn btn-link" href="{{ $back }}">Back to page list</a>
                    </div>
                </div>
            </section>
        </form>
    </section>
</x-admin-layout>
