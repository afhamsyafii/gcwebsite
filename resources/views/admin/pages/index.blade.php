

<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>Pages - {{ $group?->group_name ?? 'All pages' }}</h1>
</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Page List</h5>
          <div class="flex items-center gap-3 mb-4">
                        {{-- Create Button --}}
                        @can('pages.create')
                        <a href="{{ ($group ? route('custom.pages.create', $group) : route('pages.create')) }}"
                        class="inline-flex items-center px-4 py-2 bg-blue-500 text-white text-xs font-semibold uppercase rounded-md hover:bg-blue-600">
                            Create New Pages
                        </a>
                        @endcan

                        <a href="{{ route('page-groups.index') }}"
                            class="inline-flex items-center px-4 py-2 bg-gray-500 text-white text-xs font-semibold uppercase rounded-md hover:bg-gray-600">
                            Page Group
                        </a>
                    </div>

                    @if(session('success'))
                        <div class="mb-4 p-4 bg-green-100 text-green-700 rounded">
                            {{ session('success') }}
                        </div>
                    @endif

          <!-- Table with stripped rows -->
          <table class="table datatable">
            <thead>
              <tr>
                <th>#</th>
                <th>Page Name</th>
                <th>Group</th>
                <th>Type</th>
                <th>Url</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
            @forelse($pages as $page)
              <tr>
                <td class="align-middle">{{ $loop->iteration }}</td>
                <td class="align-middle">{{ $page->page_name }}</td>
                <td class="align-middle">{{ $page->group->group_name ?? 'N/A' }}</td>
                <td class="align-middle">
                  @if($page->page_type === 'wysiwyg')

                                                    <span class="px-2 py-1 text-xs rounded-full bg-purple-100 text-purple-700">
                                                        WYSIWYG
                                                    </span>

                                                @elseif($page->page_type === 'html')

                                                    <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-700">
                                                        HTML
                                                    </span>

                                                @elseif($page->page_type === 'static')

                                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">
                                                        STATIC
                                                    </span>

                                                @endif
                </td>
                <td class="align-middle">
                  <a href="{{ $page->full_url }}" target="_blank">
                                                    <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-700">
                                                        <code>{{ $page->full_url }}</code>
                                                    </span>
                                                </a>
                </td>
                <td class="align-middle">
                  @if($page->is_active)
                                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">
                                                        Active
                                                    </span>
                                                @else
                                                    <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-700">
                                                        Inactive
                                                    </span>
                                                @endif
                </td>
                <td class="align-middle">
                  @if(auth()->user()->can('pages.update') && (!$page->is_active || auth()->user()->can('pages.publish')))
                  <a href="{{ route('custom.pages.edit', $page->id) }}"
                                                        class="inline-flex items-center p-2 bg-indigo-200 text-indigo-900 text-xs font-semibold uppercase rounded-md hover:text-white hover:bg-indigo-600">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </a>

                  @endif
                  @if(auth()->user()->can('pages.delete') && (!$page->is_active || auth()->user()->can('pages.publish')))
                                                    <form action="{{ route('custom.pages.destroy', $page->id) }}"
                                                        method="POST"
                                                        class="inline-block"
                                                        onsubmit="return confirm('Delete this page?')">

                                                        @csrf
                                                        @method('DELETE')

                                                        <button type="submit"
                                                                class="inline-flex items-center p-2 bg-red-200 text-red-700 text-xs font-semibold uppercase rounded-md hover:text-white hover:bg-red-600">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>

                                                    </form>
                  @endif
                </td>
              </tr>
            @empty

                                        <tr>
                                            <td colspan="7" class="px-4 py-4 border text-center text-gray-500">
                                                No pages found.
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

</main><!-- End #main -->

</x-admin-layout>