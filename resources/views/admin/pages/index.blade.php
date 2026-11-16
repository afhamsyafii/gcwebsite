

<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>Pages</h1>
</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Page List</h5>
          <a href="{{ route('pages.create') }}" class="btn btn-primary">
            <i class="bi bi-plus me-1"></i> Create new
          </a>

          <!-- Table with stripped rows -->
          <table class="table datatable">
            <thead>
              <tr>
                <th>#</th>
                <th>Page Name</th>
                <th>Slug</th>
                <th>Visibility</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
            @foreach ($pages as $page)
              <tr>
                <td class="align-middle">{{ $loop->iteration }}</td>
                <td class="align-middle">{{ $page->page_name }}</td>
                <td class="align-middle">/{{ $page->slug }}</td>
                <td class="align-middle">
                      @if($page->is_active)
                      <span class="badge bg-success">Visible</span>
                      @else
                      <span class="badge bg-danger">Hidden</span>
                      @endif</td>
                <td class="align-middle">
                  <div class="d-flex justify-content-center align-items-center gap-2">
                    <a href="/admin/pages/{{ $page->id }}/edit" class="btn btn-info btn-sm">
                      <i class="bi bi-pencil-square"></i>
                    </a>
                    <form action="/admin/pages/{{ $page->id }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this content?');">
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