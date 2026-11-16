<x-admin-layout>
    <main id="main" class="main">
        <div class="pagetitle d-flex justify-content-between align-items-center">
            <h1>Edit Application</h1>

            <a href="{{ url('/admin/applications/' . $application->id) }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div><!-- End Page Title -->

        <section class="section profile">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body pt-3">
                            <form action="{{ url('/admin/applications/' . $application->id) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')

                                <h5 class="card-title">Applicant Information</h5>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Full Name</label>
                                    <input type="text" name="full_name" class="form-control" value="{{ old('full_name', $application->full_name) }}" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Email</label>
                                    <input type="email" name="email" class="form-control" value="{{ old('email', $application->email) }}" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Phone</label>
                                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $application->phone) }}" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Address</label>
                                    <textarea name="address" class="form-control" rows="2" required>{{ old('address', $application->address) }}</textarea>
                                </div>

                                <h5 class="card-title mt-4">Additional Information</h5>
                                <textarea name="other" class="form-control" rows="3">{{ old('other', $application->other) }}</textarea>

                                <h5 class="card-title mt-4">Application Status</h5>
                                <select name="status" class="form-select" required>
                                    <option value="pending" {{ $application->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="approved" {{ $application->status == 'approved' ? 'selected' : '' }}>Approved</option>
                                    <option value="rejected" {{ $application->status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                                </select>

                                <div class="mt-4 d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save"></i> Update Application
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body pt-3 text-center">
                            <h5 class="card-title">Attached Documents</h5>

                            @if($application->resume_path)
                                <a href="{{ route('applications.document', [$application, 'resume']) }}" target="_blank" class="btn btn-outline-primary w-100 mb-2">
                                    <i class="bi bi-file-earmark-text"></i> View Resume
                                </a>
                            @endif

                            @if($application->additional_doc_path)
                                <a href="{{ route('applications.document', [$application, 'additional']) }}" target="_blank" class="btn btn-outline-success w-100 mb-2">
                                    <i class="bi bi-file-earmark"></i> View Additional Document
                                </a>
                            @endif

                            <h6 class="mt-4 fw-semibold">Replace Resume</h6>
                            <input type="file" name="resume_path" class="form-control mb-3">

                            <h6 class="fw-semibold">Replace Additional Document</h6>
                            <input type="file" name="additional_doc_path" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</x-admin-layout>
