<x-admin-layout>
<main id="main" class="main">
<div class="pagetitle">
      <h1>Create New Institution</h1>
      
    </div><!-- End Page Title -->

    <section class="section">
      <div class="row">
        <div class="">

          <div class="card">
            <div class="card-body">
              <h5 class="card-title">General Form Elements</h5>

              <!-- General Form Elements -->
              <form action="{{ route('institutions.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row mb-3">
                  <label for="institution_name" class="col-sm-2 col-form-label">Institution's Name</label>
                  <div class="col-sm-10">
                    <input type="text" id="institution_name" name="institution_name" class="form-control" required>
                  </div>
                </div>
                <div class="row mb-3">
                  <label for="file_path" class="col-sm-2 col-form-label">Cover Photo</label>
                  <div class="col-sm-10">
                    <input class="form-control" id="file_path" name="file_path" type="file">
                  </div>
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
</x-admin-layout>