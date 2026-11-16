<x-admin-layout>
<main id="main" class="main">
    <div class="pagetitle">
        <h1>Edit Partner</h1>
    </div><!-- End Page Title -->

    <section class="section">
        <div class="row">
            <div class="">

                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Edit Partner Details</h5>

                        <!-- Edit Form -->
                        <form action="{{ route('partners.update', $partner->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <div class="row mb-3">
                                <label for="partner_name" class="col-sm-2 col-form-label">Partner's Name</label>
                                <div class="col-sm-10">
                                    <input type="text" id="partner_name" name="partner_name" class="form-control" value="{{ $partner->partner_name }}" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label for="file_path" class="col-sm-2 col-form-label">Cover Photo</label>
                                <div class="col-sm-10">
                                    <input class="form-control" id="file_path" name="file_path" type="file">
                                    @if ($partner->file_path)
                                        <img src="{{ asset('storage/' . $partner->file_path) }}" class="mt-2" width="150" alt="Partner Image">
                                    @endif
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
