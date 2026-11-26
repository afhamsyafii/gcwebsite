<x-admin-layout>
<x-form-content>
<x-admin.page-heading>
    <x-slot:title>Create Service</x-slot:title>
</x-admin.page-heading>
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
          <form action="{{ route('services.store') }}" method="POST" enctype="multipart/form-data">
            @csrf 
            
            <div class="row mb-3">
              <label for="service_title" class="col-sm-2 col-form-label">Service's Title</label>
              <div class="col-sm-10">
                <input type="text" id="service_title" name="service_title" class="form-control" value="{{ old('service_title') }}" required placeholder="Title for the service">
                @error('service_title')
                  <small class="text-danger">{{ $message }}</small>
                @enderror
              </div>
            </div>

            

            <div class="row mb-3">
              <label for="service_slug" class="col-sm-2 col-form-label">Slug (optional)</label>
              <div class="col-sm-10">
                <input type="text" id="service_slug" name="service_slug" class="form-control" value="{{ old('service_slug') }}" placeholder="slug">
              </div>
            </div>

            <div class="row mb-3">
              <label for="service_desc" class="col-sm-2 col-form-label">Description</label>
              <div class="col-sm-10">
                <input type="text" id="service_desc" name="service_desc" class="form-control" value="{{ old('service_desc') }}" required placeholder="Description on the service">
                @error('service_desc')
                  <small class="text-danger">{{ $message }}</small>
                @enderror
              </div>
            </div>

            <!-- Image Upload with Preview -->
            <div class="row mb-3">
              <label for="service_icon" class="col-sm-2 col-form-label">Service Icon</label>
              <div class="col-sm-10">
                @php($submittedIcon = old('service_icon'))
                <input class="form-control" id="service_icon" name="service_icon" type="text" value="{{ is_string($submittedIcon) ? $submittedIcon : '' }}" maxlength="255" placeholder="bi bi-briefcase" aria-describedby="service-icon-help">
                <small class="form-text" id="service-icon-help">Optional Bootstrap icon class. Leave blank to use bi bi-briefcase.</small>
                @error('service_icon')
                  <small class="text-danger">{{ $message }}</small>
                @enderror
              </div>
            </div>

            <!-- Image Upload with Preview -->
            <div class="row mb-3">
              <label for="file_path" class="col-sm-2 col-form-label">Cover Photo</label>
              <div class="col-sm-10">
                <input class="form-control" id="file_path" name="file_path" type="file" onchange="previewImage2(event)" accept="image/*">
                <img id="imagePreview2" style="display: none; margin-top: 10px; width: 150px; border-radius: 5px;" />
                @error('file_path')
                  <small class="text-danger">{{ $message }}</small>
                @enderror
              </div>
            </div>

            <div class="col-12">
              <label for="content">Content:</label>
              <textarea data-admin-rich-text="fallback" id="content" name="service_content" class="form-control" required>{{ old('service_content') }}</textarea>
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

<x-image-preview></x-image-preview>
</x-form-content>
</x-admin-layout>
