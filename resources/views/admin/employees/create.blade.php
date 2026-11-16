<x-admin-layout>
<main id="main" class="main">
<div class="pagetitle">
      <h1>Create</h1>
</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">General Form Elements</h5>

          <!-- General Form Elements -->
          <form action="{{ route('employees.store') }}" method="POST" enctype="multipart/form-data">
            @csrf 
            <div class="row mb-3">
              <label for="employee_name" class="col-sm-2 col-form-label">Employee's Name</label>
              <div class="col-sm-10">
                <input type="text" id="employee_name" name="employee_name" class="form-control" required placeholder="John Doe">
              </div>
            </div>
            <div class="row mb-3">
              <label for="employee_designation" class="col-sm-2 col-form-label">Designation</label>
              <div class="col-sm-10">
                <input type="text" id="employee_designation" name="employee_designation" class="form-control" required placeholder="Chief Executive Officer">
              </div>
            </div>
            <div class="row mb-3">
              <label for="employee_twitter" class="col-sm-2 col-form-label">Twitter</label>
              <div class="col-sm-10">
                <input type="text" id="employee_twitter" name="employee_twitter" class="form-control" placeholder="https://twitter.com/username">
              </div>
            </div>
            <div class="row mb-3">
              <label for="employee_instagram" class="col-sm-2 col-form-label">Instagram</label>
              <div class="col-sm-10">
                <input type="text" id="employee_instagram" name="employee_instagram" class="form-control" placeholder="https://instagram.com/username/">
              </div>
            </div>
            <div class="row mb-3">
              <label for="employee_facebook" class="col-sm-2 col-form-label">Facebook</label>
              <div class="col-sm-10">
                <input type="text" id="employee_facebook" name="employee_facebook" class="form-control" placeholder="https://facebook.com/username">
              </div>
            </div>
            <div class="row mb-3">
              <label for="employee_linkedln" class="col-sm-2 col-form-label">LinkedIn</label>
              <div class="col-sm-10">
                <input type="text" id="employee_linkedln" name="employee_linkedln" class="form-control" placeholder="https://www.linkedin.com/in/firstname-lastname-uniqueID/">
              </div>
            </div>
            <div class="row mb-3">
              <label for="sort_order" class="col-sm-2 col-form-label">Ordering</label>
              <div class="col-sm-10">
                <input type="text" id="sort_order" name="sort_order" class="form-control" placeholder="1">
              </div>
            </div>

            <!-- Image Upload with Preview -->
            <div class="row mb-3">
              <label for="file_path" class="col-sm-2 col-form-label">Cover Photo</label>
              <div class="col-sm-10">
                <input class="form-control" id="file_path" name="file_path" type="file" onchange="previewImage(event)">
                <img id="imagePreview" style="display: none; margin-top: 10px; width: 150px; border-radius: 5px;" />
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
<x-image-preview></x-image-preview>
</x-admin-layout>