<x-admin-layout>
<x-admin.page-heading description="Manage the services and supporting materials shown on the website.">
    <x-slot:title>Services</x-slot:title>
    @can('services.create')
<a href="{{ route('services.create') }}" class="btn btn-primary">
            <i class="bi bi-plus me-1"></i> Create new
          </a>
@endcan
</x-admin.page-heading>
<x-admin.feedback/>
<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">


          <!-- Table with stripped rows -->
          <x-admin.table-region label="Services">
<table class="table datatable">
            <thead>
              <tr>
                <th scope="col">#</th>
                <th scope="col">Title</th>
                <th scope="col">Description</th>
                <th scope="col">Image</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody>
            @foreach ($service as $services)
              <tr>
                <td class="align-middle">{{ $loop->iteration }}</td>
                <td class="align-middle">{{ $services['service_title'] }}</td>
                <td class="align-middle">{{ $services['service_desc'] }}</td>
                <td class="align-middle"><img class="admin-table-image" width="72" height="44" alt="" loading="lazy" src="{{ \App\Support\PublicImages::url($services->file_path) }}"></td>
                <td class="align-middle">
                  <div class="d-flex flex-wrap align-items-center gap-2">
                  @can('services.update')
<a href="/admin/services/{{ $services->id }}/edit" class="btn btn-sm btn-outline-primary" aria-label="Edit service">
                    <i class="bi bi-pencil"></i>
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
                  </div>
                </td>
              </tr>
            @endforeach
              
            </tbody>
          </table>
</x-admin.table-region>
          <!-- End Table with stripped rows -->

        </div>
      </div>

      

    </div>
  </div>
</section>



</x-admin-layout>
