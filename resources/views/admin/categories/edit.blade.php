<x-admin-layout>
<main id="main" class="main">
    <div class="pagetitle">
        <h1>Edit Category</h1>
    </div><!-- End Page Title -->

    <section class="section">
        <div class="row">
            <div class="">

                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Edit Category Name</h5>

                        <!-- Edit Form -->
                        <form action="{{ route('categories.update', $category->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <div class="row mb-3">
                                <label for="name" class="col-sm-2 col-form-label">category's Name</label>
                                <div class="col-sm-10">
                                    <input type="text" id="name" name="name" class="form-control" value="{{ $category->category_name }}" required>
                                </div>
                            </div>
                            

                            <div class="row mb-3">
                                <div class="col-sm-10">
                                    <button type="submit" class="btn btn-primary">Update</button>
                                </div>
                            </div>

                        </form><!-- End Edit Form -->

                    </div>
                </div>

            </div>
        </div>
    </section>
</main><!-- End #main -->
</x-admin-layout>
