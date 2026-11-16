<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>Users</h1>
</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Users</h5>
          @can('users.create')
          <button class="btn btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="bi bi-plus me-1"></i> Create new
          </button>
          @endcan

          <!-- Table with stripped rows -->
          <section class="section profile">
          <div class="row">
            @foreach ( $users as $user )
            <div class="col-xl-3">

              <div class="card">
                <div class="card-body profile-card pt-4 d-flex flex-column align-items-center">

                  <img src="{{ asset('storage/' . $user->file_path) }}" class="rounded-circle" width="120">
                  <h2>{{ $user->name }}</h2>
                  <h3>{{ $user->email }}</h3>
                  <div class="d-flex justify-content-center align-items-center gap-2">
                    @can('update',$user)
                    <button 
                      class="btn btn-info btn-sm edit-btn" 
                      data-id="{{ $user->id }}" 
                      data-url="/admin/users/{{ $user->id }}/edit">
                      <i class="bi bi-pencil-square"></i>
                    </button>
                    @endcan
                    @can('delete',$user)
                    <form action="/admin/users/{{ $user->id }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this content?');">
                    @csrf
                    @method('DELETE')
                      <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash3"></i></button>
                    </form>
                    @endcan
                  </div>
                </div>
              </div>

            </div>
            @endforeach
          </div>
          </section>
          <!-- End Table with stripped rows -->

        </div>
      </div>

      

    </div>
  </div>
</section>

</main><!-- End #main -->

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="createUserForm" method="POST" action="{{ route('users.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title" id="createUserModalLabel">Create New User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        
        <div class="modal-body">
          <div id="formErrors" class="alert alert-danger d-none"></div>

          <div class="mb-3">
            <label for="file_path" class="form-label">Profile Image</label>
            <input type="file" class="form-control" name="file_path">
          </div>
          <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <input type="text" class="form-control" name="name" required>
          </div>
          <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" name="email" required>
          </div>
          <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" name="password" required>
          </div>
        </div>


        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Create</button>
        </div>
      </form>
    </div>
  </div>
</div>
<!-- End Create User Modal -->

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="editUserForm" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="modal-header">
          <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div id="editFormErrors" class="alert alert-danger d-none"></div>

          <input type="hidden" id="editUserId">

          <div class="mb-3">
            <label class="form-label">Profile Image</label>
            <input type="file" class="form-control" name="file_path">
          </div>
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" class="form-control" name="name" id="editName" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" class="form-control" name="email" id="editEmail" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password (leave blank to keep current)</label>
            <input type="password" class="form-control" name="password" id="editPassword">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>
<!-- End Edit User Modal -->

<script>

document.getElementById('createUserForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const form = this;
  const formData = new FormData(form);
  const errorsDiv = document.getElementById('formErrors');

  // Reset previous errors
  errorsDiv.classList.add('d-none');
  errorsDiv.innerHTML = '';

  try {
    const response = await fetch(form.action, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': '{{ csrf_token() }}',
        'Accept': 'application/json'
      },
      body: formData
    });


    const text = await response.text(); // Get raw response (for debugging)
    console.log('Server Response:', text);

    let data;
    try {
      data = JSON.parse(text);
    } catch (err) {
      throw new Error("Response is not valid JSON. Check if controller returns JSON.");
    }

    if (!response.ok) {
      if (data.errors) {
        let errorsHtml = '<ul>';
        Object.values(data.errors).forEach(msgArray => {
          msgArray.forEach(msg => errorsHtml += `<li>${msg}</li>`);
        });
        errorsHtml += '</ul>';
        errorsDiv.innerHTML = errorsHtml;
        errorsDiv.classList.remove('d-none');
      } else {
        errorsDiv.innerHTML = data.message || 'An unknown error occurred.';
        errorsDiv.classList.remove('d-none');
      }
      return;
    }

    // ✅ Success case
    alert('✅ User created successfully!');
    form.reset();
    const modal = bootstrap.Modal.getInstance(document.getElementById('createUserModal'));
    modal.hide();
    location.reload(); // You can replace this later with dynamic card add
  } catch (error) {
    console.error('Error:', error);
    errorsDiv.innerHTML = `<strong>${error.message}</strong>`;
    errorsDiv.classList.remove('d-none');
  }
});

// === EDIT USER ===
document.querySelectorAll('.edit-btn').forEach(btn => {
  btn.addEventListener('click', async function() {
    const id = this.dataset.id;
    const url = this.dataset.url;

    try {
      const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
      const user = await res.json();

      document.getElementById('editUserId').value = user.id;
      document.getElementById('editName').value = user.name;
      document.getElementById('editEmail').value = user.email;
      document.getElementById('editPassword').value = '';

      const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
      editModal.show();

      document.getElementById('editUserForm').action = `/admin/users/${user.id}`;

    } catch (error) {
      console.error('Failed to load user data:', error);
      alert('Error loading user data.');
    }
  });
});

// === UPDATE USER ===
document.getElementById('editUserForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const form = this;
  const formData = new FormData(form);
  const errorsDiv = document.getElementById('editFormErrors');
  const id = document.getElementById('editUserId').value;

  errorsDiv.classList.add('d-none');
  errorsDiv.innerHTML = '';

  try {
    const response = await fetch(`/admin/users/${id}`, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': '{{ csrf_token() }}',
        'Accept': 'application/json',
        'X-HTTP-Method-Override': 'PUT' // Laravel friendly
      },
      body: formData
    });

    const text = await response.text();
    console.log('Update response:', text);

    let data;
    try {
      data = JSON.parse(text);
    } catch (err) {
      throw new Error("Response is not valid JSON. Check if controller returns JSON.");
    }

    if (!response.ok) {
      if (data.errors) {
        let errorsHtml = '<ul>';
        Object.values(data.errors).forEach(msgArray => {
          msgArray.forEach(msg => errorsHtml += `<li>${msg}</li>`);
        });
        errorsHtml += '</ul>';
        errorsDiv.innerHTML = errorsHtml;
        errorsDiv.classList.remove('d-none');
      } else {
        errorsDiv.innerHTML = data.message || 'An unknown error occurred.';
        errorsDiv.classList.remove('d-none');
      }
      return;
    }

    alert('✅ User updated successfully!');
    const modal = bootstrap.Modal.getInstance(document.getElementById('editUserModal'));
    modal.hide();
    location.reload();

  } catch (error) {
    console.error('Error:', error);
    errorsDiv.innerHTML = `<strong>${error.message}</strong>`;
    errorsDiv.classList.remove('d-none');
  }
});



</script>



</x-admin-layout>