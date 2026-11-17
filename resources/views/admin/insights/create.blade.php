<x-admin-layout>
<x-form-content>
<main id="main" class="main">
<div class="pagetitle">
    <h1>Create / Edit Insight</h1>
</div><!-- End Page Title -->

<section class="section">
  <div class="row justify-content-center">
    <div class="col-lg-12">

      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="card-title mb-4">Insight Details</h5>

          <!-- Form -->
          <form action="{{ isset($insight) ? route('insights.update', $insight->id) : route('insights.store') }}"
                method="POST" enctype="multipart/form-data">
              @csrf
              @if(isset($insight))
                  @method('PUT')
              @endif

              <div class="row g-3">

                <!-- Title -->
                <div class="col-12">
                  <label for="title" class="form-label">Title</label>
                  <input type="text" id="title" name="title" class="form-control"
                         placeholder="Enter Insight Title"
                         value="{{ old('title', $insight->title ?? '') }}" required>
                </div>

                <!-- Author & Category -->
                <div class="col-md-6">
                  <label for="author" class="form-label">Author</label>
                  <input type="text" id="author" name="author" class="form-control"
                         placeholder="John Doe"
                         value="{{ old('author', $insight->author ?? '') }}">
                </div>

                <div class="col-md-6">
                  <label for="category_id" class="form-label">Category</label>
                  <select id="category_id" name="category_id" class="form-select" required>
                      <option value="" disabled selected>Select a category</option>
                      @foreach ($categories as $category)
                          <option value="{{ $category->id }}"
                              {{ (isset($insight) && $insight->category_id == $category->id) ? 'selected' : '' }}>
                              {{ $category->name }}
                          </option>
                      @endforeach
                  </select>
                </div>

                <!-- Status & Tags -->
                <div class="col-md-6">
                  <label for="status" class="form-label">Status</label>
                  <select id="status" name="status" class="form-select" required>
                      @php
                        $statuses = auth()->user()->can('insights.publish') ? ['draft','published','archived'] : ['draft','archived'];
                      @endphp
                      @foreach($statuses as $status)
                          <option value="{{ $status }}"
                              {{ old('status', $insight->status ?? 'draft') == $status ? 'selected' : '' }}>
                              {{ ucfirst($status) }}
                          </option>
                      @endforeach
                  </select>
                </div>

                <!-- Tags (Multi-select with Searchable UI) -->
                <div class="col-md-6">
                    <label for="tags" class="form-label">Tags</label>
                    <select id="tags" name="tags[]" class="form-select select2-tags" multiple>
                        @foreach ($tags as $tag)
                            <option value="{{ $tag->id }}"
                                {{ (isset($insight) && $insight->tags->contains($tag->id)) ? 'selected' : '' }}>
                                {{ $tag->name }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Type to search and select multiple tags. Press <kbd>Ctrl</kbd> (Windows) or <kbd>Cmd</kbd> (Mac) to select multiple.</small>
                </div>

                <!-- Featured Image -->
                <div class="col-12">
                  <label class="form-label">Featured Image</label>
                  <input type="file" name="featured_image" class="form-control"
                         onchange="previewImage(event)">
                  @if(isset($insight) && $insight->featured_image)
                      <img id="imagePreview" src="{{ asset('storage/'.$insight->featured_image) }}" 
                           class="mt-2 rounded" style="width: 300px;" />
                  @else
                      <img id="imagePreview" style="display: none; margin-top: 10px; width: 300px; border-radius: 5px;" />
                  @endif
                </div>

                <!-- Content -->
                <div class="col-12">
                  <label class="form-label">Content</label>
                  <textarea id="content" name="content" class="form-control" rows="6" required>
                    {{ old('content', $insight->content ?? '') }}
                  </textarea>
                </div>

                <!-- SEO Fields -->
                <div class="col-md-6">
                  <label class="form-label">Meta Title</label>
                  <input type="text" name="meta_title" class="form-control"
                         value="{{ old('meta_title', $insight->meta_title ?? '') }}">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Meta Description</label>
                  <textarea name="meta_description" class="form-control" rows="2">{{ old('meta_description', $insight->meta_description ?? '') }}</textarea>
                </div>

                <!-- Buttons -->
                <div class="col-12 text-center mt-3">
                  <button type="submit" class="btn btn-primary">{{ isset($insight) ? 'Update' : 'Create' }}</button>
                  <button type="reset" class="btn btn-secondary">Reset</button>
                </div>

              </div>
          </form>

        </div>
      </div>

    </div>
  </div>
</section>
</main>

<x-image-preview></x-image-preview>
</x-form-content>
</x-admin-layout>

<!-- Optional JS for multi-select tags and rich text editor -->

@push('styles')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

@endpush
@push('scripts')
<!-- Select2 CSS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    // Image preview
    function previewImage(event) {
        const reader = new FileReader();
        reader.onload = function(){
            const output = document.getElementById('imagePreview');
            output.src = reader.result;
            output.style.display = 'block';
        };
        reader.readAsDataURL(event.target.files[0]);
    }

    $(document).ready(function() {
        // Initialize Select2 for tags
        $('.select2-tags').select2({
            placeholder: "Select tags",
            allowClear: true,
            width: '100%'
        });
    });

    // Optional: Initialize a rich text editor, e.g., TinyMCE
    tinymce.init({
    license_key: 'gpl',
        selector: '#content',
        height: 400,
        menubar: false,
        plugins: 'lists link image preview',
        toolbar: 'undo redo | formatselect | bold italic underline | bullist numlist | link image | preview'
    });

    // Optional: Initialize tags multi-select with Select2
    $('#tags').select2({
        placeholder: "Select tags",
        allowClear: true
    });
</script>
@endpush