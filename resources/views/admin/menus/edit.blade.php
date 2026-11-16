<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>Edit Menu</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
      <li class="breadcrumb-item"><a href="{{ route('menus.index') }}">Menus</a></li>
      <li class="breadcrumb-item active">Edit</li>
    </ol>
  </nav>
</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Edit Menu</h5>

          <form action="{{ route('menus.update', $menu->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Menu Name</label>
              <div class="col-sm-10">
                <input type="text" 
                       name="menu_name" 
                       class="form-control @error('menu_name') is-invalid @enderror"
                       value="{{ old('menu_name', $menu->menu_name) }}"
                       required>
                @error('menu_name')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>
            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Location</label>
              <div class="col-sm-10">
                <select name="location_name" class="form-select">
                  <option value="header" {{ $menu->location_name == 'header' ? 'selected' : '' }}>Header</option>
                  <option value="footer" {{ $menu->location_name == 'footer' ? 'selected' : '' }}>Footer</option>
                  <option value="sidebar" {{ $menu->location_name == 'sidebar' ? 'selected' : '' }}>Sidebar</option>
                </select>
              </div>
            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Visibility</label>
              <div class="col-sm-10">
                <select name="visibility" class="form-select">
                  <option value="1" {{ $menu->visibility ? 'selected' : '' }}>Visible</option>
                  <option value="0" {{ !$menu->visibility ? 'selected' : '' }}>Hidden</option>
                </select>
              </div>
            </div>

            <div class="row mb-3">
              <label class="col-sm-2 col-form-label">Sort Order</label>
              <div class="col-sm-10">
                <input type="number" 
                       name="sort_order" 
                       class="form-control"
                       value="{{ old('sort_order', $menu->sort_order) }}">
              </div>
            </div>

            <div class="text-end">
              <a href="{{ route('menus.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back
              </a>

              <button type="submit" class="btn btn-success">
                <i class="bi bi-save"></i> Update Menu
              </button>
            </div>

          </form>

        </div>
      </div>

    </div>
  </div>
</section>

</main><!-- End #main -->

</x-admin-layout>
