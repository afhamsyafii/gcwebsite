<x-admin-layout>
<x-admin.page-heading description="Manage website navigation menus and their items.">
    <x-slot:title>Menu Management</x-slot:title>
    @can('menus.create')<a href="{{ route('menus.create') }}" class="btn btn-primary">
            <i class="bi bi-plus me-1"></i> Create new Menu
          </a>@endcan
</x-admin.page-heading>
<x-admin.feedback/>
<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Menus</h5>


          <!-- Table with stripped rows -->
          <x-admin.table-region label="Menu Management">
<table class="table datatable">
            <thead>
              <tr>
                <th scope="col">#</th>
                <th scope="col">Menu Name</th>
                <th scope="col">Location</th>
                <th scope="col">Visible</th>
                <th scope="col">Sort Order</th>
                <th scope="col">Action</th>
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
                        class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-list-ul"></i>
                        </a>

                        <!-- Edit -->
                        @can('menus.update')
                        <a href="{{ route('menus.edit', $menu->id) }}" 
                        class="btn btn-outline-primary btn-sm" aria-label="Edit menu">
                        <i class="bi bi-pencil-square"></i>
                        </a>

                        <!-- Delete -->
                        @endcan
                        @can('menus.delete')
                        <form action="{{ route('menus.destroy', $menu->id) }}" 
                            method="POST" 
                            onsubmit="return confirm('Delete this menu?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Delete menu">
                            <i class="bi bi-trash3"></i>
                        </button>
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
