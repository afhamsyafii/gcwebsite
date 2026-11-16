<x-admin-layout>

<main id="main" class="main">

  <div class="pagetitle">
    <h1>Careers</h1>
  </div><!-- End Page Title -->

  <section class="section">
    <div class="row">
      <div class="col-lg-12">

        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Job Applications</h5>
            <a href="{{ route('careers.create') }}" class="btn btn-primary mb-3">
              <i class="bi bi-plus me-1"></i> Create new
            </a>

            <!-- Table -->
            <table class="table datatable align-middle text-nowrap">
              <thead class="table-light">
                <tr>
                  <th>No.</th>
                  <th>Applicant Full Name</th>
                  <th>Job Applied</th>
                  <th>Employment Type</th>
                  <th>Application Date</th>
                  <th>Status</th>
                  <th class="text-center">Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($applications as $career_applications)
                  <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $career_applications->full_name }}</td>
                    <td>{{ $career_applications->career->title }}</td>
                    <td>{{ $career_applications->career->employment_type }}</td>
                    <td>{{ \Carbon\Carbon::parse($career_applications->created_at)->format('F j, Y') }}</td>
                    
                    <!-- Status Dropdown -->
                    <td>
                      <form action="{{ route('applications.updateStatus', $career_applications->id) }}" method="POST" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                          <option value="pending" {{ $career_applications->status === 'pending' ? 'selected' : '' }}>Pending</option>
                          <option value="approved" {{ $career_applications->status === 'approved' ? 'selected' : '' }}>Approved</option>
                          <option value="rejected" {{ $career_applications->status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                          <option value="on-hold" {{ $career_applications->status === 'on-hold' ? 'selected' : '' }}>On-Hold</option>
                        </select>
                      </form>
                    </td>

                    <!-- View & Delete Buttons Inline -->
                    <td class="text-center">
                      <div class="d-flex justify-content-center align-items-center gap-2">
                        <a href="/admin/applications/{{ $career_applications->id }}/" class="btn btn-success btn-sm">
                          <i class="bi bi-eye text-white"></i>
                        </a>
                        <a href="/admin/applications/{{ $career_applications->id }}/edit" class="btn btn-info btn-sm">
                          <i class="bi bi-pencil-square"></i>
                        </a>
                        <form action="/admin/applications/{{ $career_applications->id }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this application?');" class="m-0">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-danger btn-sm">
                            <i class="bi bi-trash3"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
            <!-- End Table -->

          </div>
        </div>

      </div>
    </div>
  </section>

</main>

</x-admin-layout>
