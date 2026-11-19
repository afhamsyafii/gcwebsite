<x-admin-layout>
<x-form-content>
<main id="main" class="main">
<div class="pagetitle">
      <h1>Edit Page</h1>
      
    </div><!-- End Page Title -->

    <section class="section">
      <div class="row">
        <div class="">

            <div class="card">
                <div class="card-body">
                <!-- Page Group Info -->
                    <div class="mb-6">

                        <h3 class="text-lg font-semibold text-gray-800">
                            {{ $group->group_name }}
                        </h3>

                        <p class="text-sm text-gray-500">
                            {{ $group->description }}
                        </p>

                    </div>

                <!-- Multi Columns Form -->
                <form class="row g-3" method="POST"
                        action="{{ route('custom.pages.update', $page->id) }}"
                        enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <input type="hidden" name="_content_version" value="{{ old('_content_version', \App\Services\CmsPublishing::version($page)) }}">
                    <div class="col-md-12">
                        <label for="page_name" class="form-label">Page Name</label>
                        <input type="text"
                                   name="page_name"
                                   id="page_name"
                                   value="{{ old('page_name', $page->page_name) }}"
                                   class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                                   required>

                        <p class="text-xs text-gray-500 mt-1">
                            URL:
                            <span id="slugPreview"></span>
                        </p>

                         @error('page_name')
                                <p class="text-red-500 text-sm mt-1">
                                    {{ $message }}
                                </p>
                            @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                                Page Type
                            </label>

                            <select
                                name="page_type"
                                id="page_type"
                                class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                            >
                                <option
                                    value="wysiwyg"
                                    {{ old('page_type', $page->page_type) === 'wysiwyg' ? 'selected' : '' }}
                                >
                                    WYSIWYG Editor
                                </option>

                                <option
                                    value="html"
                                    {{ old('page_type', $page->page_type) === 'html' ? 'selected' : '' }}
                                >
                                    HTML File
                                </option>

                                <option
                                    value="static"
                                    {{ old('page_type', $page->page_type) === 'static' ? 'selected' : '' }}
                                >
                                    Static Website ZIP
                                </option>
                            </select>

                            @error('page_type')
                                <p class="text-red-500 text-sm mt-1">
                                    {{ $message }}
                                </p>
                            @enderror
                    </div>
                    <div class="col-12" id="wysiwyg-section">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                                Page Content
                            </label>
                        <textarea
                                name="page_content"
                                id="content"
                                rows="10"
                                class="w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                            >{{ old('page_content', $page->page_content) }}</textarea>
                    </div>                  
                    <!-- HTML -->
                        <div id="html-section" class="mb-5 hidden">

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Replace HTML File
                            </label>

                            <input
                                type="file"
                                name="html_file"
                                accept=".html,.htm"
                                class="w-full border border-gray-300 rounded-md p-2"
                            >

                            @if($page->file_path)
                                <p class="text-xs text-gray-500 mt-2">
                                    Current file:
                                    {{ basename($page->file_path) }}
                                </p>
                            @endif

                        </div>

                        <!-- Static ZIP -->
                        <div id="static-section" class="mb-5 hidden">

                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Replace Static Website ZIP
                            </label>

                            <input
                                type="file"
                                name="static_zip"
                                accept=".zip"
                                class="w-full border border-gray-300 rounded-md p-2"
                            >


                            <div class="mt-2 text-xs text-gray-500">
                                <p class="font-medium">ZIP should contain:</p>

                                <ul class="list-disc ml-5 mt-1">
                                    <li>index.html</li>
                                    <li>CSS files</li>
                                    <li>JavaScript files</li>
                                    <li>Images</li>
                                    <li>Fonts</li>
                                </ul>
                            </div>

                        </div>
                    <!-- Active -->
                        <div class="mb-5">

                            <label class="inline-flex items-center">

                                <input
                                    type="checkbox"
                                    name="is_active"
                                    value="1"
                                    {{ old('is_active', $page->is_active) ? 'checked' : '' }}
                                    class="rounded border-gray-300"
                                >

                                <span class="ml-2 text-sm text-gray-700">
                                    Active
                                </span>

                            </label>

                        </div>
                    
                    <!-- Buttons -->
                        <div class="flex items-center justify-between gap-3">

                            <div class="flex items-center gap-3">

                                <!-- Cancel -->
                                <a
                                    href="{{ route('custom.pages.index', $group->id) }}"
                                    class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600"
                                >
                                    Cancel
                                </a>

                                <!-- Update -->
                                <button
                                    type="submit"
                                    class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600"
                                >
                                    Update Page
                                </button>

                            </div>

                        </div>
                </form><!-- End Multi Columns Form -->

                </div>
            </div>

            </div>

        </div>
      </div>
    </section>
    </main><!-- End #main -->
    <script>

        const pageName = document.getElementById('page_name');
        const slugPreview = document.getElementById('slugPreview');

        function updateSlugPreview() {

            let slug = pageName.value
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/(^-|-$)/g, '');

            slugPreview.textContent = slug
                ? '/pages/'+ '{{ $group->slug }}' + '/' + slug
                : '';
        }

        pageName.addEventListener(
            'input',
            updateSlugPreview
        );

        updateSlugPreview();

        const pageType = document.getElementById('page_type');

        const wysiwygSection = document.getElementById('wysiwyg-section');
        const htmlSection = document.getElementById('html-section');
        const staticSection = document.getElementById('static-section');

        function updatePageType() {

            wysiwygSection.classList.add('hidden');
            htmlSection.classList.add('hidden');
            staticSection.classList.add('hidden');

            if (pageType.value === 'wysiwyg') {
                wysiwygSection.classList.remove('hidden');
            }

            if (pageType.value === 'html') {
                htmlSection.classList.remove('hidden');
            }

            if (pageType.value === 'static') {
                staticSection.classList.remove('hidden');
            }
        }

        pageType.addEventListener('change', updatePageType);

        updatePageType();

    </script>
    <x-image-preview></x-image-preview>
</x-form-content>
</x-admin-layout>