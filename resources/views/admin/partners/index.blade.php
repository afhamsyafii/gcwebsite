<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>Partners</h1>

</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Partners</h5>
          <a href="{{ route('partners.create') }}" class="btn btn-primary">
            <i class="bi bi-plus me-1"></i> Create new
          </a>

          <!-- Table with stripped rows -->
          <table class="table datatable">
            <thead>
              <tr>
                <th>#</th>
                <th>Name</th>
                <th>Image</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
            @foreach ($partner as $partners)
            <tr>
                <td class="align-middle">{{ $loop->iteration }}</td>
                <td class="align-middle">{{ $partners['partner_name'] }}</td>
                <td class="align-middle"><img style="width:100px;"src="{{ asset('storage/' . $partners->file_path) }}"></td>
                <td class="align-middle">
                  <a href="/admin/partners/{{ $partners->id }}/edit" class="btn btn-info">
                    <i class="bi bi-pencil text-white"></i>
                  </a>
                  <form action="/admin/partners/{{ $partners->id }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this content?');">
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