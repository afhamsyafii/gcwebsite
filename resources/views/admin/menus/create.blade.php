<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>Create Menu</h1> 
</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-lg-8">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">New Menu</h5>

          <form action="{{ route('menus.store') }}" method="POST">
            @csrf

            <!-- Menu Name -->
            <div class="mb-3">
              <label for="menu_name" class="form-label">Menu Name <span class="text-danger">*</span></label>
              <input 
                type="text" 
                name="menu_name" 
                id="menu_name" 
                class="form-control" 
                value="{{ old('menu_name') }}" 
                required>
            </div>

            <!-- Location -->
            <div class="mb-3">
              <label for="location_name" class="form-label">Location</label>
              <select name="location_name" id="location_name" class="form-select">
                <option value="header" {{ old('location_name') == 'header' ? 'selected' : '' }}>Header</option>
                <option value="footer" {{ old('location_name') == 'footer' ? 'selected' : '' }}>Footer</option>
                <option value="sidebar" {{ old('location_name') == 'sidebar' ? 'selected' : '' }}>Sidebar</option>
              </select>
            </div>

            <!-- Sort Order -->
            <div class="mb-3">
              <label for="sort_order" class="form-label">Sort Order</label>
              <input 
                type="number" 
                name="sort_order" 
                id="sort_order" 
                class="form-control" 
                value="{{ old('sort_order', 1) }}">
            </div>

            <!-- Visibility -->
            <div class="form-check form-switch mb-3">
              <input type="checkbox" name="visibility" value="1" checked>

              <label class="form-check-label" for="visibility">
                Visible in Frontend
              </label>
            </div>

            <!-- Buttons -->
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-save"></i> Save Menu
            </button>

            <a href="{{ route('menus.index') }}" class="btn btn-secondary">
              Cancel
            </a>

          </form>

        </div>
      </div>

    </div>
  </div>
</section>

</main><!-- End #main -->

</x-admin-layout>
