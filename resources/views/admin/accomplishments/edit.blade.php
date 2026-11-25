<x-admin-layout>
    <x-form-content>
        <x-admin.page-heading>
            <x-slot:title>Edit Accomplishment</x-slot:title>
        </x-admin.page-heading>
        <section class="section">
            <div class="row">
                <div class="">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Edit Accomplishment Form</h5>

                            <!-- Display Validation Errors -->
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul>
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <!-- General Form Elements -->
                            <form action="{{ route('accomplishments.update', $accomplishment->id) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('PATCH')

                                <div class="row mb-3">
                                    <label for="accomplishment_name" class="col-sm-2 col-form-label">Accomplishment's Name</label>
                                    <div class="col-sm-10">
                                        <input type="text" id="accomplishment_name" name="accomplishment_name" class="form-control" value="{{ $accomplishment->accomplishment_name }}" required placeholder="Name of the accomplishment">
                                        @error('accomplishment_name')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <label for="desc" class="col-sm-2 col-form-label">Description</label>
                                    <div class="col-sm-10">
                                        <input type="text" id="desc" name="desc" class="form-control" value="{{ $accomplishment->desc }}" required placeholder="Description of the accomplishment">
                                        @error('desc')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label for="file_path" class="col-sm-2 col-form-label">Accomplishment Image</label>
                                    <div class="col-sm-10">
                                        <input type="file" id="file_path" name="file_path" class="form-control" accept="image/jpeg,image/png">
                                        @if ($imageUrl = \App\Support\PublicImages::availableUrl($accomplishment->file_path))
                                            <img id="imagePreview" src="{{ $imageUrl }}" alt="Current Image" style="max-width: 200px; max-height: 200px;">
                                        @endif
                                        @error('file_path')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label for="award_date" class="col-sm-2 col-form-label">Date of Accomplishment</label>
                                    <div class="col-sm-10">
                                        <input type="date" id="award_date" name="award_date" class="form-control" value="{{ $accomplishment->award_date }}" required>
                                        @error('award_date')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label for="award_by" class="col-sm-2 col-form-label">Awarded By</label>
                                    <div class="col-sm-10">
                                        <input type="text" id="award_by" name="award_by" class="form-control" value="{{ $accomplishment->award_by }}" required placeholder="Name of the awarding organization or individual">
                                        @error('award_by')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label for="sort_order" class="col-sm-2 col-form-label">Sort Order</label>
                                    <div class="col-sm-10">
                                        <input type="number" id="sort_order" name="sort_order" class="form-control" value="{{ $accomplishment->sort_order }}" required placeholder="Sort order for display">
                                        @error('sort_order')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label for="is_active" class="col-sm-2 col-form-label">Is Active</label>
                                    <div class="col-sm-10">
                                        <select id="is_active" name="is_active" class="form-select" required>
                                            <option value="1" @selected((int) old('is_active', $accomplishment->is_active) === 1)>Yes</option>
                                            <option value="0" @selected((int) old('is_active', $accomplishment->is_active) === 0)>No</option>
                                        </select>
                                        @error('is_active')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>


                                <!-- Additional form fields can be added here -->

                                <div class="row mb-3">
                                    <div class="col-sm-10 offset-sm-2">
                                        <button type="submit" class="btn btn-primary">Create Accomplishment</button>
                                    </div>
                                </div>
                            </form><!-- End General Form Elements -->

                        </div>
                    </div>

                </div>
            </div>
        </section>
    </x-form-content>
    <x-image-preview></x-image-preview>
</x-admin-layout>