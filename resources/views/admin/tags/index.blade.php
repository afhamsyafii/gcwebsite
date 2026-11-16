<x-admin-layout>
<x-form-content>
<main id="main" class="main">
<div class="pagetitle">
    <h1>Insight Tags</h1>
</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Manage Tags</h5>

          <!-- Button to trigger modal for creating a new tag -->
          <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#createTagModal">
              + Create New Tag
          </button>

          <!-- Tags Table -->
          <table class="table table-striped">
              <thead>
                  <tr>
                      <th>#</th>
                      <th>Tag Name</th>
                      <th>Created At</th>
                      <th>Actions</th>
                  </tr>
              </thead>
              <tbody>
                  @foreach($tags as $tag)
                      <tr>
                          <td>{{ $loop->iteration }}</td>
                          <td>{{ $tag->name }}</td>
                          <td>{{ $tag->created_at->format('d M Y') }}</td>
                          <td>
                              <!-- Edit button triggers edit modal -->
                              <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editTagModal{{ $tag->id }}">
                                  Edit
                              </button>

                              <!-- Delete form -->
                              <form action="{{ route('tags.destroy', $tag->id) }}" method="POST" style="display:inline-block;">
                                  @csrf
                                  @method('DELETE')
                                  <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                      Delete
                                  </button>
                              </form>
                          </td>
                      </tr>

                      <!-- Edit Tag Modal -->
                      <div class="modal fade" id="editTagModal{{ $tag->id }}" tabindex="-1">
                          <div class="modal-dialog">
                              <div class="modal-content">
                                  <div class="modal-header">
                                      <h5 class="modal-title">Edit Tag</h5>
                                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                  </div>
                                  <form action="{{ route('tags.update', $tag->id) }}" method="POST">
                                      @csrf
                                      @method('PUT')
                                      <div class="modal-body">
                                          <div class="mb-3">
                                              <label class="form-label">Tag Name</label>
                                              <input type="text" name="name" class="form-control" value="{{ $tag->name }}" required>
                                          </div>
                                      </div>
                                      <div class="modal-footer">
                                          <button type="submit" class="btn btn-primary">Update</button>
                                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                      </div>
                                  </form>
                              </div>
                          </div>
                      </div>

                  @endforeach
              </tbody>
          </table>

      </div>
    </div>
  </div>
</section>

<!-- Create Tag Modal -->
<div class="modal fade" id="createTagModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Tag</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('tags.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tag Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter tag name" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Create</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

</main>
</x-form-content>
</x-admin-layout>