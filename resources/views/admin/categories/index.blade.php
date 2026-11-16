<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>Categories</h1>

</div><!-- End Page Title -->

<section class="section">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Insight Categories</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
        + Add Category
    </button>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
<div class="alert alert-danger">{{ session('error') }}</div>
@endif

<table class="table table-bordered align-middle">
    <thead>
        <tr>
            <th>#</th>
            <th>Name</th>
            <th>Insight Count</th>
            <th>Created At</th>
            <th width="180">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($category as $cat)
        <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $cat->name }}</td>
            <td>{{ $cat->insights_count ?? 0 }}</td>
            <td>{{ $cat->created_at->format('d M Y') }}</td>
            <td>
                <!-- Edit Button -->
                <button class="btn btn-sm btn-warning" data-bs-toggle="modal" 
                        data-bs-target="#editCategoryModal{{ $cat->id }}">
                    Edit
                </button>

                <!-- Delete Form -->
                <form action="{{ route('categories.destroy', $cat->id) }}" 
                      method="POST" class="d-inline">
                    @csrf
                    @method('DELETE')
                    <button onclick="return confirm('Delete this category?')" class="btn btn-sm btn-danger">
                        Delete
                    </button>
                </form>

                <!-- Edit Modal -->
                <div class="modal fade" id="editCategoryModal{{ $cat->id }}" tabindex="-1">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title">Edit Category</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <form action="{{ route('categories.update', $cat->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="name{{ $cat->id }}" class="form-label">Category Name</label>
                                <input type="text" name="name" id="name{{ $cat->id }}" 
                                       class="form-control" value="{{ old('name', $cat->name) }}" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                          <button type="submit" class="btn btn-success">Update</button>
                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>
 
<!-- Create Modal -->
<div class="modal fade" id="createCategoryModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add New Category</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="{{ route('categories.store') }}" method="POST">
        @csrf
        <div class="modal-body">
            <div class="mb-3">
                <label for="name" class="form-label">Category Name</label>
                <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
            </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Save Category</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</section>

</main><!-- End #main -->

</x-admin-layout>