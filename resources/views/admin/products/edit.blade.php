<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>Edit Product</x-slot:title>
</x-admin.page-heading>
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
                        <form action="{{ route('products.update', $product->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')
<input type="hidden" name="_version" value="{{ \App\Services\Website\Administration::version($product) }}">

                            <!-- Product Name -->
                            <div class="row mb-3">
                                <label for="product_name" class="col-sm-2 col-form-label">Product Name</label>
                                <div class="col-sm-10">
                                    <input type="text" id="product_name" name="product_name" class="form-control" value="{{ old('product_name', $product->product_name) }}" required>
                                </div>
                            </div>

                            <!-- Product Type -->
                            <div class="row mb-3">
                                <label for="product_type" class="col-sm-2 col-form-label">Product Type</label>
                                <div class="col-sm-10">
                                    <input type="text" id="product_type" name="product_type" class="form-control" value="{{ old('product_type', $product->product_type) }}" required>
                                </div>
                            </div>

                            <!-- Product Group -->
                            <div class="row mb-3">
                                <label for="product_group" class="col-sm-2 col-form-label">Product Group</label>
                                <div class="col-sm-10">
                                    <select id="product_group" name="product_group" class="form-select" required>
                                        <option value="">-- Select Group --</option>
                                        <option value="Senang Product" {{ old('product_group', $product->product_group) == 'Senang Product' ? 'selected' : '' }}>Senang Product</option>
                                        <option value="General Product" {{ old('product_group', $product->product_group) == 'General Product' ? 'selected' : '' }}>General Product</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <label for="status" class="col-sm-2 col-form-label">Publication status</label>
                                <div class="col-sm-10">
                                    <select id="status" name="status" class="form-select">
                                        <option value="1" @selected(old('status', $product->status) == 1)>Published</option>
                                        <option value="0" @selected(old('status', $product->status) == 0)>Hidden</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Product Description -->
                            <div class="row mb-3">
                                <label for="product_desc" class="col-sm-2 col-form-label">Product Description</label>
                                <div class="col-sm-10">
                                    <textarea id="product_desc" name="product_desc" class="form-control" rows="4" required>{{ old('product_desc', $product->product_desc) }}</textarea>
                                </div>
                            </div>

                            <!-- Product URL -->
                            <div class="row mb-3">
                                <label for="product_url" class="col-sm-2 col-form-label">Product URL</label>
                                <div class="col-sm-10">
                                    <input type="text" id="product_url" name="product_url" class="form-control" value="{{ old('product_url', $product->product_url) }}">
                                </div>
                            </div>

                            <!-- Cover Photo -->
                            <div class="row mb-3">
                                <label for="file_path" class="col-sm-2 col-form-label">Cover Photo</label>
                                <div class="col-sm-10">
                                    @if($product->file_path)
                                        <div class="mb-2">
                                            <img src="{{ asset('storage/' . $product->file_path) }}" alt="Product Image" width="150">
                                        </div>
                                    @endif
                                    <x-admin.upload-input id="file_path" name="file_path" policy="product"/>
                                    <small class="text-muted">Leave empty to keep current image</small>
                                </div>
                            </div>


                            <!-- Dynamic Product Features -->
                            <div class="row mb-3">
                                <label class="col-sm-2 col-form-label">Product Features</label>

                                <div class="col-sm-10">
                                    <div id="features">

                                        <!-- Feature Row -->
                                         @foreach(old('features', $product->features->toArray()) as $i => $feature)
                                            <div class="feature-row row g-2 align-items-center mb-2">
                                                <div class="col-md-8">
                                                    <input type="text"
                                                        name="features[{{ $i }}][feature_title]"
                                                        placeholder="Feature title"
                                                        class="form-control"
                                                        value="{{ $feature['feature_title'] }}"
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
                                        @endforeach

                                    </div>
                                </div>
                            </div>

                            <!-- Submit -->
                            <div class="row mb-3">
                                <div class="col-sm-10 offset-sm-2">
                                    <button type="submit" class="btn btn-primary">Update</button>
                                    <a href="{{ route('products.index') }}" class="btn btn-secondary ">Cancel</a>
                                </div>
                            </div>

                        </form><!-- End Form -->

                    </div>
                </div>

            </div>
        </div>
    </section>


<script>
    let index = {{ count(old('features', $product->features->toArray())) }};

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
        btn.parentElement.remove();
    }
</script>
</x-admin-layout>
