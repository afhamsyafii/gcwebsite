<x-admin-layout>
  <x-form-content>
    <main id="main" class="main">
      <div class="pagetitle">
        <h1>Edit Job</h1>
      </div>
<!-- End Page Title -->

      <section class="section">
        <div class="row">
          <div class="col-lg-12">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title">Edit Job Form</h5>

                @include('admin.seo.feedback')
<!-- Edit Job Form -->
                <form action="{{ route('careers.update', $career->id) }}" method="POST" enctype="multipart/form-data">
                  @csrf
                  @method('PUT')
                  <input type="hidden" name="_version" value="{{ old('_version',\App\Services\Careers\Access::version($career)) }}">

                  <!-- Job Title and Employment Type -->
                  <div class="row mb-3">
                    <div class="col-md-6">
                      <label for="career_title" class="form-label">Job Title</label>
                      <input type="text" id="career_title" name="career_title" class="form-control" 
                             value="{{ old('career_title', $career->career_title) }}" required>
                    </div>

                    <div class="col-md-6">
                      <label for="employment_type" class="form-label">Employment Type</label>
                      <input class="form-control" id="employment_type" name="employment_type" maxlength="100" list="employment_type-options" value="{{ old('employment_type',$career->employment_type) }}">
<datalist id="employment_type-options">
<option value="Full-Time">
<option value="Part-Time">
<option value="Contract">
<option value="Internship">
</datalist>
                    </div>
                  </div>

                  <!-- Work Type -->
                  <div class="row mb-3">
                    <div class="col-md-6">
                      <label for="work_type" class="form-label">Work Type</label>
                      <input class="form-control" id="work_type" name="work_type" maxlength="100" list="work_type-options" value="{{ old('work_type',$career->work_type) }}">
<datalist id="work_type-options">
<option value="On-site">
<option value="Remote">
<option value="Hybrid">
</datalist>
                    </div>
                  </div>

                  <!-- Description -->
                  <div class="row mb-3">
                    <div class="col-12">
                      <label for="career_description" class="form-label">Description</label>
                      <textarea id="content" name="career_description" class="form-control" rows="5" required>{{ old('career_description', $career->career_description) }}</textarea>
                    </div>
                  </div>

                  <!-- Status -->
                  <div class="row mb-3">
                    <div class="col-md-6">
                      <label for="status" class="form-label">Status</label>
                      <select id="status" name="status" class="form-select" required>
                        <option value="open" {{ old('status', $career->status) == 'open' ? 'selected' : '' }}>Open</option>
                        <option value="closed" {{ old('status', $career->status) == 'closed' ? 'selected' : '' }}>Closed</option>
                      </select>
                    </div>
                  </div>

                  <!-- Submit Button -->
                  <div class="row mb-3">
                    <div class="col-sm-10">
                      <button type="submit" class="btn btn-success">Update</button>
                      <a href="{{ route('careers.index') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                  </div>
                </form>
<!-- End Edit Job Form -->

              </div>
            </div>
          </div>
        </div>
      </section>
    </main>
<!-- End #main -->
  </x-form-content>
</x-admin-layout>
