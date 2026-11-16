<x-admin-layout>
    <main id="main" class="main">
        <div class="pagetitle d-flex justify-content-between align-items-center">
            <h1>Application Details</h1>

            <div>
                <a href="/admin/applications/" class="btn btn-secondary me-2">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
                <a href="/admin/applications/{{ $application->id }}/edit" class="btn btn-warning me-2">
                    <i class="bi bi-pencil-square"></i> Edit
                </a>
                <form action="/admin/applications/{{ $application->id }}" method="POST" class="d-inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure to delete this application?')">
                        <i class="bi bi-trash"></i> Delete
                    </button>
                </form>
            </div>
        </div><!-- End Page Title -->

        <section class="section profile">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body pt-3">
                            <h5 class="card-title">Applicant Information</h5>

                            <div class="row mb-2">
                                <label class="col-sm-4 fw-bold">Full Name:</label>
                                <div class="col-sm-8">{{ $application->full_name }}</div>
                            </div>
                            <div class="row mb-2">
                                <label class="col-sm-4 fw-bold">Email:</label>
                                <div class="col-sm-8">{{ $application->email }}</div>
                            </div>
                            <div class="row mb-2">
                                <label class="col-sm-4 fw-bold">Phone:</label>
                                <div class="col-sm-8">{{ $application->phone }}</div>
                            </div>
                            <div class="row mb-2">
                                <label class="col-sm-4 fw-bold">Address:</label>
                                <div class="col-sm-8">{{ $application->address }}</div>
                            </div>

                            <h5 class="card-title mt-4">Applied For</h5>
                            <div class="mb-2">
                                {{ $application->career->title ?? 'N/A' }}
                            </div>

                            <h5 class="card-title mt-4">Additional Information</h5>
                            <p>{{ $application->other ?? '-' }}</p>

                            <h5 class="card-title mt-4">Status</h5>
                            <span class="badge 
                                @if($application->status == 'pending') bg-warning 
                                @elseif($application->status == 'approved') bg-success 
                                @else bg-danger @endif">
                                {{ ucfirst($application->status) }}
                            </span>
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

                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</x-admin-layout>
