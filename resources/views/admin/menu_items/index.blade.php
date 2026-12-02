<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>Menu Items - {{ ucfirst($menu->location_name) }}</x-slot:title>
    @can('menus.create')
    <a href="{{ route('menu.items.create', $menu->id) }}" class="btn btn-primary">
      <i class="bi bi-plus"></i> Add Menu Item
    </a>
    @endcan
    <a href="{{ route('menus.index') }}" class="btn btn-outline-secondary">
      <i class="bi bi-list"></i> Menu List
    </a>
</x-admin.page-heading>
<x-admin.feedback/>
<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">

          <x-admin.table-region label="Records">
<table class="table datatable align-middle">
            <thead>
              <tr>
                <th scope="col">Serial</th>
                <th scope="col">Title</th>
                <th scope="col">URL</th>
                <th scope="col">Parent</th>
                <th scope="col">Status</th>
                <th scope="col">Sort Order</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>

            <tbody>
            @foreach($menuItems as $item)
              <tr>

                <!-- Serial -->
                <td>{{ $loop->iteration }}</td>

                <!-- Title + Children Badge -->
                <td>
                  <strong>{{ $item->item_name }}</strong>

                  @if($item->children->count() > 0)
                    <span class="badge bg-danger ms-2">
                      {{ $item->children->count() }} children
                    </span>
                  @endif
                </td>

                <!-- URL -->
                <td>
                  <code>{{ $item->url ?? '#' }}</code>
                </td>

                <!-- Parent -->
                <td>
                  @if($item->parent)
                    <span class="badge bg-secondary">{{ $item->parent->item_name }}</span>
                  @else
                    <span class="badge bg-light text-dark">Root</span>
                  @endif
                </td>

                <!-- Status -->
                <td>
                  @if($item->visibility)
                    <x-admin.status value="Visible" tone="positive"/>
                  @else
                    <x-admin.status value="Hidden"/>
                  @endif
                </td>

                <!-- Sort Order -->
                <td>{{ $item->sort_order }}</td>

                <!-- Actions -->
                <td class="text-end">
                  <div class="d-flex justify-content-end gap-2">

                    @can('menus.update')
                    <a href="{{ route('menu.items.edit', $item->id) }}" 
                       class="btn btn-outline-primary btn-sm" aria-label="Edit menu item">
                      <i class="bi bi-pencil-square"></i>
                    </a>

                    @endcan
                    @can('menus.delete')
                    <form action="{{ route('menu.items.destroy', $item->id) }}" 
                          method="POST"
                          onsubmit="return confirm('Delete this menu item?');">
                      @csrf
                      @method('DELETE')
                      <input type="hidden" name="_version" value="{{ \App\Services\Website\Administration::version($item) }}">
                      <button class="btn btn-outline-danger btn-sm" aria-label="Delete menu item">
                        <i class="bi bi-trash"></i>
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

        </div>
      </div>

    </div>
  </div>
</section>



</x-admin-layout>
