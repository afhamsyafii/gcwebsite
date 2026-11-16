<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle d-flex justify-content-between align-items-center">
  <h1>Menu Items - {{ ucfirst($menu->location_name) }}</h1>

  <div>
    <a href="{{ route('menu.items.create', $menu->id) }}" class="btn btn-dark me-2">
      <i class="bi bi-plus"></i> Add Menu Item
    </a>
    <a href="{{ route('menus.index') }}" class="btn btn-dark">
      <i class="bi bi-list"></i> Menu List
    </a>
  </div> 
</div><!-- End Page Title -->


<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">

          <table class="table datatable align-middle">
            <thead>
              <tr>
                <th>Serial</th>
                <th>Title</th>
                <th>URL</th>
                <th>Parent</th>
                <th>Status</th>
                <th>Sort Order</th>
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
                    <i class="bi bi-check-circle-fill text-primary fs-5"></i>
                  @else
                    <i class="bi bi-x-circle-fill text-danger fs-5"></i>
                  @endif
                </td>

                <!-- Sort Order -->
                <td>{{ $item->sort_order }}</td>

                <!-- Actions -->
                <td class="text-end">
                  <div class="d-flex justify-content-end gap-2">

                    <a href="{{ route('menu.items.edit', $item->id) }}" 
                       class="btn btn-dark btn-sm">
                      <i class="bi bi-pencil-square"></i>
                    </a>

                    <form action="{{ route('menu.items.destroy', $item->id) }}" 
                          method="POST"
                          onsubmit="return confirm('Delete this menu item?');">
                      @csrf
                      @method('DELETE')
                      <button class="btn btn-danger btn-sm">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>

                  </div>
                </td>

              </tr>
            @endforeach
            </tbody>

          </table>

        </div>
      </div>

    </div>
  </div>
</section>

</main>

</x-admin-layout>
