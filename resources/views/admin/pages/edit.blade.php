



<x-admin-layout>
<x-form-content>
<main id="main" class="main">
<div class="pagetitle">
      <h1>Create</h1>
      
    </div><!-- End Page Title -->

    <section class="section">
      <div class="row">
        <div class="">

            <div class="card">
                <div class="card-body">
                <h5 class="card-title">Create Custom Pages Details</h5>

                <!-- Multi Columns Form -->
                <form class="row g-3" action="{{ route('pages.update',$page) }}" method="POST" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <input type="hidden" name="_content_version" value="{{ old('_content_version', \App\Services\CmsPublishing::version($page)) }}">
                    <div class="col-md-12">
                        <label for="page_name" class="form-label">Page Name</label>
                        <input type="text" id="page_name" name="page_name" class="form-control" value="{{ $page->page_name }}" required>
                    </div>
                    <div class="col-md-6">
                        <label for="slug" class="form-label">Slug (optional)</label>
                        <input type="text" id="slug" name="slug" class="form-control" value="{{ $page->slug }}">
                    </div>
                    <div class="col-12">
                        <label for="page_content">Content:</label>
                        <textarea id="content" name="page_content" class="form-control" required>{{ $page->page_content }}</textarea>
                    </div>                  
                    @can('pages.publish')
                    <input type="hidden" name="is_active" value="0">
                    <div class="form-check mb-3">
                      <input type="checkbox" name="is_active" @checked(old('is_active', $page->is_active ?? true)) class="form-check-input" value="1">
                      <label class="form-check-label">Visible</label>
                    </div>
                    @else
                    <p class="text-muted">This content will be saved as a draft. Publishing requires approval.</p>
                    @endcan
                    
                    <div class="text-center col-12" >
                        <button type="submit" class="btn btn-primary">Submit</button>
                        <button type="reset" class="btn btn-secondary">Reset</button>
                    </div>
                </form><!-- End Multi Columns Form -->

                </div>
            </div>

            </div>

        </div>
      </div>
    </section>
    </main><!-- End #main -->
    <x-image-preview></x-image-preview>
</x-form-content>
</x-admin-layout>