<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>Employee</h1>
</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Employee</h5>
          <a href="{{ route('employees.create') }}" class="btn btn-primary">
            <i class="bi bi-plus me-1"></i> Create new
          </a>

          <!-- Table with stripped rows -->
          <table class="table datatable">
            <thead>
              <tr>
                <th>#</th>
                <th>Name</th>
                <th>Designation</th>
                <th>Image</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
            @foreach ($employee as $employees)
              <tr>
                <td class="align-middle">{{ $loop->iteration }}</td>
                <td class="align-middle">{{ $employees['employee_name'] }}</td>
                <td class="align-middle">{{ $employees['employee_designation'] }}</td>
                <td class="align-middle"><img style="width:100px;"src="{{ asset('storage/' . $employees->file_path) }}" alt="Employee Image"></td>
                <td class="align-middle">
                  <a href="/admin/employees/{{ $employees->id }}/edit" class="btn btn-info">
                    <i class="bi bi-pencil text-white"></i>
                  </a>
                  <form action="/admin/employees/{{ $employees->id }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this content?');">
                  @csrf
                  @method('DELETE')
                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash3"></i></button>
                  </form>
                  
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