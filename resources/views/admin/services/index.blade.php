<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>Services</h1>
</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Services</h5>
          @can('services.create')
<a href="{{ route('services.create') }}" class="btn btn-primary">
            <i class="bi bi-plus me-1"></i> Create new
          </a>
@endcan

          <!-- Table with stripped rows -->
          <table class="table datatable">
            <thead>
              <tr>
                <th>#</th>
                <th>Title</th>
                <th>Description</th>
                <th>Image</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
            @foreach ($service as $services)
              <tr>
                <td class="align-middle">{{ $loop->iteration }}</td>
                <td class="align-middle">{{ $services['service_title'] }}</td>
                <td class="align-middle">{{ $services['service_desc'] }}</td>
                <td class="align-middle"><img style="width:100px;"src="{{ asset('storage/' . $services->file_path) }}"></td>
                <td class="align-middle">
                  @can('services.update')
<a href="/admin/services/{{ $services->id }}/edit" class="btn btn-info" aria-label="Edit service">
                    <i class="bi bi-pencil text-white"></i>
                  </a>
@endcan
                  @can('services.delete')
<form action="/admin/services/{{ $services->id }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this content?');">
                  @csrf
                  @method('DELETE')
<input type="hidden" name="_version" value="{{ \App\Services\Website\Administration::version($services) }}">
                    <button type="submit" class="btn btn-danger" aria-label="Delete service"><i class="bi bi-trash3"></i></button>
                  </form>
@endcan
                  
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