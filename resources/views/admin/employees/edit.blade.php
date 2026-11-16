<x-admin-layout>
<main id="main" class="main">
    <div class="pagetitle">
        <h1>Edit Employee</h1>
    </div><!-- End Page Title -->

    <section class="section">
        <div class="row">
            <div class="">

                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Edit Employee Details</h5>

                        <!-- Edit Form -->
                        <form action="{{ route('employees.update', $employee->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <div class="row mb-3">
                                <label for="employee_name" class="col-sm-2 col-form-label">Employee's Name</label>
                                <div class="col-sm-10">
                                    <input type="text" id="employee_name" name="employee_name" class="form-control" value="{{ $employee->employee_name }}" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="employee_designation" class="col-sm-2 col-form-label">Designation</label>
                                <div class="col-sm-10">
                                    <input type="text" id="employee_designation" name="employee_designation" class="form-control" value="{{ $employee->employee_designation }}" required placeholder="Chief Executive Officer">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="employee_twitter" class="col-sm-2 col-form-label">Twitter</label>
                                <div class="col-sm-10">
                                    <input type="text" id="employee_twitter" name="employee_twitter" class="form-control" value="{{ $employee->employee_twitter }}" placeholder="https://twitter.com/username">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="employee_instagram" class="col-sm-2 col-form-label">Instagram</label>
                                <div class="col-sm-10">
                                    <input type="text" id="employee_instagram" name="employee_instagram" class="form-control" value="{{ $employee->employee_instagram }}" placeholder="https://instagram.com/username/">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="employee_facebook" class="col-sm-2 col-form-label">Facebook</label>
                                <div class="col-sm-10">
                                    <input type="text" id="employee_facebook" name="employee_facebook" class="form-control" value="{{ $employee->employee_facebook }}" placeholder="https://facebook.com/username">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="employee_linkedln" class="col-sm-2 col-form-label">LinkedIn</label>
                                <div class="col-sm-10">
                                    <input type="text" id="employee_linkedln" name="employee_linkedln" class="form-control" value="{{ $employee->employee_linkedln }}" placeholder="https://www.linkedin.com/in/firstname-lastname-uniqueID/">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="sort_order" class="col-sm-2 col-form-label">Ordering</label>
                                <div class="col-sm-10">
                                    <input type="text" id="sort_order" name="sort_order" class="form-control" value="{{ $employee->sort_order }}" placeholder="sort order">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="file_path" class="col-sm-2 col-form-label">Cover Photo</label>
                                <div class="col-sm-10">
                                    <input class="form-control" id="file_path" name="file_path" type="file">
                                    @if ($employee->file_path)
                                        <img src="{{ asset('storage/' . $employee->file_path) }}" class="mt-2" width="150" alt="employee Image">
                                    @endif
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-sm-10">
                                    <button type="submit" class="btn btn-primary">Update</button>
                                </div>
                            </div>

                        </form><!-- End Edit employee Form -->

                    </div>
                </div>

            </div>
        </div>
    </section>
</main><!-- End #main -->
</x-admin-layout>
