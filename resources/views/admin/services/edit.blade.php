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
          <h5 class="card-title">Create Service Form</h5>

          <!-- Display Validation Errors -->
          @if ($errors->any())
            <div class="alert alert-danger">
              <ul>
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          <!-- General Form Elements -->
          <form action="{{ route('services.update', $services->id) }}" method="POST" enctype="multipart/form-data">
            @csrf 
            @method('PATCH')
            <input type="hidden" name="_version" value="{{ \App\Services\Website\Administration::version($services) }}">
            
            <div class="row mb-3">
              <label for="service_title" class="col-sm-2 col-form-label">Service's Title</label>
              <div class="col-sm-10">
                <input type="text" id="service_title" name="service_title" class="form-control" value="{{ $services->service_title }}" required placeholder="Title for the service">
                @error('service_title')
                  <small class="text-danger">{{ $message }}</small>
                @enderror
              </div>
            </div>

            <div class="row mb-3">
              <label for="slug" class="col-sm-2 col-form-label">Existing URL (retained)</label>
              <div class="col-sm-10">
                <input type="text" id="slug" name="slug" readonly class="form-control" value="{{ old('slug', $services->service_slug) }}" placeholder="slug">
              </div>
            </div>

            <div class="row mb-3">
              <label for="service_desc" class="col-sm-2 col-form-label">Description</label>
              <div class="col-sm-10">
                <input type="text" id="service_desc" name="service_desc" class="form-control" value="{{ $services->service_desc }}" required placeholder="Description on the service">
                @error('service_desc')
                  <small class="text-danger">{{ $message }}</small>
                @enderror
              </div>
            </div>

            <!-- Image Upload with Preview -->
            <div class="row mb-3">
              <label for="service_icon" class="col-sm-2 col-form-label">Service Icon</label>
              <div class="col-sm-10">
                <input class="form-control" id="service_icon" name="service_icon" type="file" onchange="previewImage(event)" accept="image/*">
                <img id="imagePreview" 
                                src="{{ asset('storage/' . $services->service_icon) }}" 
                                class="mt-2" width="300" alt="Service Icon" 
                                style="{{ $services->service_icon ? '' : 'display: none;' }}">
                @error('service_icon')
                  <small class="text-danger">{{ $message }}</small>
                @enderror
              </div>
            </div>

            <!-- Image Upload with Preview -->
            <div class="row mb-3">
              <label for="file_path" class="col-sm-2 col-form-label">Cover Photo</label>
              <div class="col-sm-10">
                <input class="form-control" id="file_path" name="file_path" type="file" onchange="previewImage(event)" accept="image/*">
                <img id="imagePreview2" 
                                src="{{ asset('storage/' . $services->file_path) }}" 
                                class="mt-2" width="300" alt="Cover Image" 
                                style="{{ $services->file_path ? '' : 'display: none;' }}">
                @error('file_path')
                  <small class="text-danger">{{ $message }}</small>
                @enderror
              </div>
            </div>

            <div class="col-12">
              <label for="service_content">Content:</label>
              <textarea id="content" name="service_content" class="form-control" required>{{ $services->service_content }}</textarea>
              @error('service_content')
                <small class="text-danger">{{ $message }}</small>
              @enderror
            </div>

            <div class="row mb-3">
              <div class="col-sm-10">
                <button type="submit" class="btn btn-primary">Submit</button>
              </div>
            </div>

          </form><!-- End General Form Elements -->

        </div>
      </div>

    </div>
  </div>
</section>
</main><!-- End #main -->
<x-image-preview></x-image-preview>
</x-form-content>
</x-admin-layout>
