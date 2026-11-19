

<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>{{ __('Page Groups') }}</h1>
</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Page Groups List</h5>
          @can('page-groups.create')
            <button 
                onclick="openCreateModal()"
                class="btn btn-primary">
                <i class="bi bi-plus me-1"></i> Create new
            </button>
          @endcan

            <!-- Success Message -->
            @if(session('success'))
                <div class="mt-4 p-4 rounded-lg bg-green-100 text-green-700">
                    {{ session('success') }}
                </div>
            @endif
          
          <!-- Table with stripped rows -->
          <table class="table datatable">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Description</th>
                <th>Page Count</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
            @forelse ($groups as $group)
              <tr>
                <td class="align-middle">{{ $loop->iteration }}</td>
                <td class="align-middle">
                    <div class="font-semibold text-gray-900">
                        {{ $group->group_name }}
                    </div>
                    <small class="text-gray-500">
                        {{ $group->slug }}
                    </small>
                </td>
                <td class="align-middle">{{ $group->description }}</td>
                <td class="align-middle">
                    <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-700">
                        {{ $group->pages_count ?? $group->pages->count() }}
                    </span>
                </td>
                <td class="align-middle">
                  <!-- View Pages -->
                    <a
                        href="{{ route('custom.pages.index', $group->id) }}"
                        class="inline-flex items-center p-2 bg-yellow-200 text-yellow-700 text-xs font-semibold uppercase rounded-md hover:text-white hover:bg-yellow-600"
                        >
                        <i class="fa-solid fa-list"></i>
                    </a>

                    <!-- Edit -->
                    <button
                        type="button"
                        onclick='openEditModal(
                        {{ $group->id }},
                        @json($group->group_name),
                        @json($group->description)
                        )'
                        class="inline-flex items-center p-2 bg-indigo-200 text-indigo-900 text-xs font-semibold uppercase rounded-md hover:text-white hover:bg-indigo-600">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>

                    <!-- Delete -->
                    <form
                        action="{{ route('page-groups.destroy', $group->id) }}"
                        method="POST"
                        class="inline-block"
                        onsubmit="return confirm('Delete this page group?')"
                    >
                        @csrf
                        @method('DELETE')

                        <button
                            type="submit"
                            class="inline-flex items-center p-2 bg-red-200 text-red-700 text-xs font-semibold uppercase rounded-md hover:text-white hover:bg-red-600"
                        >
                            <i class="fa-solid fa-trash"></i>
                        </button>

                    </form>
                </td>
              </tr>
            @empty

                <tr>
                    <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                        No page groups found.
                    </td>
                 </tr>

            @endforelse
              
            </tbody>
          </table>
          <!-- End Table with stripped rows -->

        </div>
      </div>

      

    </div>
  </div>
</section>

<!-- CREATE MODAL -->
    <div
        id="createModal"
        class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center"
    >

        <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-6">

            <h3 class="text-lg font-semibold mb-4">
                Create New Page Group
            </h3>

            <form
                method="POST"
                action="{{ route('page-groups.store') }}"
            >
                @csrf

                <div class="mb-4">

                    <label class="block text-sm font-medium text-gray-700">
                        Group Name
                    </label>

                    <input
                        type="text"
                        name="group_name"
                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"
                        required
                    >

                </div>

                <div class="mb-4">

                    <label class="block text-sm font-medium text-gray-700">
                        Description
                    </label>

                    <textarea
                        name="description"
                        rows="3"
                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"
                    ></textarea>

                </div>

                <div class="flex justify-end gap-2">

                    <button
                        type="button"
                        onclick="closeModal()"
                        class="px-4 py-2 bg-gray-500 text-white rounded-md"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="px-4 py-2 bg-blue-500 text-white rounded-md"
                    >
                        Create
                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- EDIT MODAL -->
    <div
        id="editModal"
        class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center"
    >

        <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-6">

            <h3 class="text-lg font-semibold mb-4">
                Edit Page Group
            </h3>

            <form method="POST" id="editForm">

                @csrf
                @method('PUT')

                <div class="mb-4">

                    <label class="block text-sm font-medium text-gray-700">
                        Group Name
                    </label>

                    <input
                        type="text"
                        name="group_name"
                        id="edit_group_name"
                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"
                        required
                    >

                </div>

                <div class="mb-4">

                    <label class="block text-sm font-medium text-gray-700">
                        Description
                    </label>

                    <textarea
                        name="description"
                        id="edit_description"
                        rows="3"
                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"
                    ></textarea>

                </div>

                <div class="flex justify-between gap-2">

                    <button
                        type="button"
                        onclick="closeModal()"
                        class="px-4 py-2 bg-gray-500 text-white rounded-md"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="px-4 py-2 bg-blue-500 text-white rounded-md"
                    >
                        Update
                    </button>

                </div>

            </form>

        </div>

    </div>

    <script>

        function openCreateModal() {
            document.getElementById('createModal')
                .classList.remove('hidden');
        }

        function openEditModal(id, name, description) {

            document.getElementById('editModal')
                .classList.remove('hidden');

            document.getElementById('edit_group_name')
                .value = name;

            document.getElementById('edit_description')
                .value = description ?? '';

            document.getElementById('editForm')
                .action = `/admin/page-groups/${id}`;
        }

        function closeModal() {

            document.getElementById('createModal')
                .classList.add('hidden');

            document.getElementById('editModal')
                .classList.add('hidden');
        }

    </script>

</main><!-- End #main -->

</x-admin-layout>