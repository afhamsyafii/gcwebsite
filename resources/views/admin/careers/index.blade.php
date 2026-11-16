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
          <h5 class="card-title">Job List</h5>
          <a href="{{ route('careers.create') }}" class="btn btn-primary">
            <i class="bi bi-plus me-1"></i> Create new
          </a>

          <!-- Table with stripped rows -->
          <table class="table datatable">
            <thead>
              <tr>
                <th>No.</th>
                <th>Job Title</th>
                <th>Employment Type</th>
                <th>Work Type</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($career as $careers )
              <tr>
                <td class="align-middle">{{ $loop->iteration }}</td>
                <td class="align-middle">{{ $careers['career_title'] }}</td>
                <td class="align-middle">{{ $careers['employment_type'] }}</td>
                <td class="align-middle">{{ $careers['work_type'] }}</td>
                <td class="align-middle">
                  @if ($careers['status'] === 'open')
                    <span class="badge bg-success">Open</span>
                  @else
                    <span class="badge bg-secondary">Closed</span>
                  @endif
                </td>
                <td class="align-middle">
                  <div class="d-flex justify-content-center align-items-center gap-2">
                    <a href="/admin/careers/{{ $careers->id }}/edit" class="btn btn-info btn-sm">
                      <i class="bi bi-pencil-square text-white"></i>
                    </a>
                    <form action="/admin/careers/{{ $careers->id }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this content?');">
                    @csrf
                    @method('DELETE')
                      <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash3"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
              
            </tbody>
          </table>
          <!-- End Table with stripped rows -->

        </div>
      </div>

    </div>
  </div>
</section>

</main><!-- End #main -->

</x-admin-layout>