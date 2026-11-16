<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>Manage Menu</h1> 
</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Menus</h5>
          <a href="{{ route('menus.create') }}" class="btn btn-primary mb-3">
            <i class="bi bi-plus me-1"></i> Create new Menu
          </a>

          <!-- Table with stripped rows -->
          <table class="table datatable">
            <thead>
              <tr>
                <th>#</th>
                <th>Menu Name</th>
                <th>Location</th>
                <th>Visible</th>
                <th>Sort Order</th>
                <th>Action</th>
              </tr>
            </thead>

            <tbody>
            @foreach($menus as $menu)
              <tr>
                <td class="align-middle">{{ $loop->iteration }}</td>
                <td class="align-middle">{{ $menu->menu_name }}</td>

                <td class="align-middle">
                  <span class="badge bg-info text-dark">
                    {{ ucfirst($menu->location_name) }}
                  </span>
                </td>

                <td class="align-middle">
                  @if($menu->visibility)
                    <span class="badge bg-success">Visible</span>
                  @else
                    <span class="badge bg-danger">Hidden</span>
                  @endif
                </td>

                <td class="align-middle">{{ $menu->sort_order }}</td>

                <td class="align-middle">
                    <div class="d-flex gap-2">

                        <!-- Manage Menu Items -->
                        <a href="{{ route('menu.items.index', $menu->id) }}" 
                        class="btn btn-warning btn-sm">
                        <i class="bi bi-list-ul"></i>
                        </a>

                        <!-- Edit -->
                        <a href="{{ route('menus.edit', $menu->id) }}" 
                        class="btn btn-info btn-sm">
                        <i class="bi bi-pencil-square"></i>
                        </a>

                        <!-- Delete -->
                        <form action="{{ route('menus.destroy', $menu->id) }}" 
                            method="POST" 
                            onsubmit="return confirm('Delete this menu?');">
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
          <!-- End Table with stripped rows -->

        </div>
      </div>

    </div>
  </div>
</section>

</main><!-- End #main -->

</x-admin-layout>
