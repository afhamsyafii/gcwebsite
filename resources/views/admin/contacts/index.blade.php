<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>Messages</h1>

</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Messages</h5>
          

          <!-- Table with stripped rows -->
          @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
          <div class="table-responsive"><table class="table table-responsive">
            <thead>
                <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Subject</th>
                <th>Date</th>
                <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($contacts as $contact)
                <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $contact->full_name }}</td>
                <td>{{ $contact->email }}</td>
                <td>{{ $contact->subject }}</td>
                <td>{{ $contact->created_at->format('d M Y') }}</td>
                <td>
                    <a href="{{ route('admin.contacts.show', $contact->id) }}" class="btn btn-sm btn-success" title="View" aria-label="View">
                        <i class="bi bi-eye text-white"></i>
                    </a>
                    @can('contacts.delete')
                    <form action="/admin/contacts/{{ $contact->id }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this message?');" class="m-0">
                    @csrf   
                    @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" title="Delete" aria-label="Delete">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </form>
                    @endcan
                </td>
                </tr>
                @endforeach
            </tbody>
          </table></div>
          {{ $contacts->links() }}
          <!-- End Table with stripped rows -->

        </div>
      </div>

    </div>
  </div>
</section>

</main><!-- End #main -->

</x-admin-layout>