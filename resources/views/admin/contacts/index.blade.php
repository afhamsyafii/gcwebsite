<x-admin-layout>
<x-admin.page-heading description="Review messages and service enquiries received through the website.">
    <x-slot:title>Contact Messages</x-slot:title>
</x-admin.page-heading>
<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Messages</h5>
          

          <!-- Table with stripped rows -->
          @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
          <x-admin.table-region label="Contact Messages">
<table class="table datatable" data-current-page-only>
            <thead>
                <tr>
                <th scope="col">#</th>
                <th scope="col">Name</th>
                <th scope="col">Email</th>
                <th scope="col">Subject</th>
                <th scope="col">Date</th>
                <th scope="col">Action</th>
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
          </table>
</x-admin.table-region>
          {{ $contacts->links('pagination::bootstrap-5') }}
          <!-- End Table with stripped rows -->

        </div>
      </div>

    </div>
  </div>
</section>



</x-admin-layout>
