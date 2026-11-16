<x-admin-layout>
  <x-form-content>
    <main id="main" class="main">
      <div class="pagetitle">
        <h1>Edit Job</h1>
      </div><!-- End Page Title -->

      <section class="section">
        <div class="row">
          <div class="col-lg-12">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title">Edit Job Form</h5>

                <!-- Edit Job Form -->
                <form action="{{ route('careers.update', $career->id) }}" method="POST" enctype="multipart/form-data">
                  @csrf
                  @method('PUT')

                  <!-- Job Title and Employment Type -->
                  <div class="row mb-3">
                    <div class="col-md-6">
                      <label for="career_title" class="form-label">Job Title</label>
                      <input type="text" id="career_title" name="career_title" class="form-control" 
                             value="{{ old('career_title', $career->career_title) }}" required>
                    </div>

                    <div class="col-md-6">
                      <label for="employment_type" class="form-label">Employment Type</label>
                      <select id="employment_type" name="employment_type" class="form-select" required>
                        <option value="Full-Time" {{ old('employment_type', $career->employment_type) == 'Full-Time' ? 'selected' : '' }}>Full-Time</option>
                        <option value="Part-Time" {{ old('employment_type', $career->employment_type) == 'Part-Time' ? 'selected' : '' }}>Part-Time</option>
                        <option value="Contract" {{ old('employment_type', $career->employment_type) == 'Contract' ? 'selected' : '' }}>Contract</option>
                        <option value="Internship" {{ old('employment_type', $career->employment_type) == 'Internship' ? 'selected' : '' }}>Internship</option>
                      </select>
                    </div>
                  </div>

                  <!-- Work Type -->
                  <div class="row mb-3">
                    <div class="col-md-6">
                      <label for="work_type" class="form-label">Work Type</label>
                      <select id="work_type" name="work_type" class="form-select" required>
                        <option value="On-site" {{ old('work_type', $career->work_type) == 'On-site' ? 'selected' : '' }}>On-site</option>
                        <option value="Remote" {{ old('work_type', $career->work_type) == 'Remote' ? 'selected' : '' }}>Remote</option>
                        <option value="Hybrid" {{ old('work_type', $career->work_type) == 'Hybrid' ? 'selected' : '' }}>Hybrid</option>
                      </select>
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
                </form><!-- End Edit Job Form -->

              </div>
            </div>
          </div>
        </div>
      </section>
    </main><!-- End #main -->
  </x-form-content>
</x-admin-layout>
