<x-admin-layout>
<main id="main" class="main">
    <div class="pagetitle">
        <h1>Create Product</h1>
    </div><!-- End Page Title -->

    <section class="section">
        <div class="row">
            <div class="col-12">

                <div class="card">
                    <div class="card-body">
                        <a href="{{ route('products.index') }}" class="btn btn-secondary btn-sm mt-2">Back to lists</a>
                        <h5 class="card-title">Product Details</h5>

                        <!-- Display Validation Errors -->
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Product Form -->
                        <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf

                            <!-- Product Name -->
                            <div class="row mb-3">
                                <label for="product_name" class="col-sm-2 col-form-label">Product Name</label>
                                <div class="col-sm-10">
                                    <input type="text" id="product_name" name="product_name" class="form-control" value="{{ old('product_name') }}" required>
                                </div>
                            </div>

                            <!-- Product Type -->
                            <div class="row mb-3">
                                <label for="product_type" class="col-sm-2 col-form-label">Product Type</label>
                                <div class="col-sm-10">
                                    <input type="text" id="product_type" name="product_type" class="form-control" value="{{ old('product_type') }}" required>
                                </div>
                            </div>

                            <!-- Product Group -->
                            <div class="row mb-3">
                                <label for="product_group" class="col-sm-2 col-form-label">Product Group</label>
                                <div class="col-sm-10">
                                    <select id="product_group" name="product_group" class="form-select" required>
                                        <option value="">-- Select Group --</option>
                                        <option value="Senang Product" {{ old('product_group') == 'Senang Product' ? 'selected' : '' }}>Senang Product</option>
                                        <option value="General Product" {{ old('product_group') == 'General Product' ? 'selected' : '' }}>General Product</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Product Description -->
                            <div class="row mb-3">
                                <label for="product_desc" class="col-sm-2 col-form-label">Product Description</label>
                                <div class="col-sm-10">
                                    <textarea id="product_desc" name="product_desc" class="form-control" rows="4" required></textarea>
                                </div>
                            </div>

                            <!-- Product URL -->
                            <div class="row mb-3">
                                <label for="product_url" class="col-sm-2 col-form-label">Product URL</label>
                                <div class="col-sm-10">
                                    <input type="text" id="product_url" name="product_url" class="form-control" value="{{ old('product_url') }}">
                                </div>
                            </div>

                            <!-- Cover Photo -->
                            <div class="row mb-3">
                                <label for="file_path" class="col-sm-2 col-form-label">Cover Photo</label>
                                <div class="col-sm-10">
                                    <input type="file" id="file_path" name="file_path" class="form-control" accept="image/*" required>
                                </div>
                            </div>

                            <!-- Dynamic Product Features -->
                            <div class="row mb-3">
                                <label class="col-sm-2 col-form-label">Product Features</label>

                                <div class="col-sm-10">
                                    <div id="features">

                                        <!-- Feature Row -->
                                        <div class="feature-row row g-2 align-items-center mb-2">
                                            <div class="col-md-8">
                                                <input type="text"
                                                    name="features[0][feature_title]"
                                                    placeholder="Feature title"
                                                    class="form-control"
                                                    required>
                                            </div>

                                            <div class="col-md-4 d-flex gap-2">
                                                <button type="button"
                                                        class="btn btn-danger btn-sm"
                                                        onclick="removeRow(this)">
                                                    Remove
                                                </button>

                                                <button type="button"
                                                        class="btn btn-success btn-sm"
                                                        onclick="addRow()">
                                                    + Add
                                                </button>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>


                            <!-- Submit -->
                            <div class="row mb-3">
                                <div class="col-sm-10 offset-sm-2">
                                    <button type="submit" class="btn btn-primary">Create Product</button>
                                    <a href="{{ route('products.index') }}" class="btn btn-secondary ">Cancel</a>
                                </div>
                            </div>

                        </form><!-- End Form -->

                    </div>
                </div>

            </div>
        </div>
    </section>
</main><!-- End #main -->

<script>
    let index = 1;

    function addRow() {
        const container = document.getElementById("features");

        const row = document.createElement("div");
        row.className = "feature-row row g-2 align-items-center mb-2";

        row.innerHTML = `
            <div class="col-md-8">
                <input type="text"
                       name="features[${index}][feature_title]"
                       placeholder="Feature title"
                       class="form-control"
                       required>
            </div>

            <div class="col-md-4 d-flex gap-2">
                <button type="button"
                        class="btn btn-danger btn-sm"
                        onclick="removeRow(this)">
                    Remove
                </button>

                <button type="button"
                        class="btn btn-success btn-sm"
                        onclick="addRow()">
                    + Add
                </button>
            </div>
        `;

        container.appendChild(row);
        index++;
    }

    function removeRow(btn) {
        const rows = document.querySelectorAll('.feature-row');
        if (rows.length > 1) {
            btn.closest('.feature-row').remove();
        }
    }
</script>
</x-admin-layout>
