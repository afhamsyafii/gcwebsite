<x-admin-layout>
  <x-form-content>
    <main id="main" class="main">
      <div class="pagetitle">
        <h1>Create New Job</h1>
      </div><!-- End Page Title -->

      <section class="section">
        <div class="row">
          <div class="col-lg-12">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title">New Job Form</h5>

                <!-- General Form Elements -->
                <form action="{{ route('careers.store') }}" method="POST" enctype="multipart/form-data">
                  @csrf

                  <!-- Job Title and Employment Type -->
                  <div class="row mb-3">
                    <div class="col-md-6">
                      <label for="career_title" class="form-label">Job Title</label>
                      <input type="text" id="career_title" name="career_title" class="form-control" required>
                    </div>

                    <div class="col-md-6">
                      <label for="employment_type" class="form-label">Employment Type</label>
                      <select id="employment_type" name="employment_type" class="form-select" required>
                        <option value="Full-Time">Full-Time</option>
                        <option value="Part-Time">Part-Time</option>
                        <option value="Contract">Contract</option>
                        <option value="Internship">Internship</option>
                      </select>
                    </div>
                  </div>

                  <!-- Work Type -->
                  <div class="row mb-3">
                    <div class="col-md-6">
                      <label for="work_type" class="form-label">Work Type</label>
                      <select id="work_type" name="work_type" class="form-select" required>
                        <option value="On-site">On-site</option>
                        <option value="Remote">Remote</option>
                        <option value="Hybrid">Hybrid</option>
                      </select>
                    </div>
                  </div>

                  <!-- Description -->
                  <div class="row mb-3">
                    <div class="col-12">
                      <label for="career_description" class="form-label">Description</label>
                      <textarea id="content" name="career_description" class="form-control" rows="5" required></textarea>
                    </div>
                  </div>

                  <!-- Status -->
                  <div class="row mb-3">
                    <div class="col-md-6">
                      <label for="status" class="form-label">Status</label>
                      <select id="status" name="status" class="form-select" required>
                        <option value="open">Open</option>
                        <option value="closed">Closed</option>
                      </select>
                    </div>
                  </div>

                  <!-- Submit Button -->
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
  </x-form-content>
</x-admin-layout>
