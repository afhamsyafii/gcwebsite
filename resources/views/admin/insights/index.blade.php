<x-admin-layout>
<x-admin.page-heading description="Manage company news, blog posts and events.">
    <x-slot:title>Insights & Company News</x-slot:title>
    @can('insights.create')
<a href="{{ route('insights.create') }}" class="btn btn-primary">
                            + Create Insight
                        </a>
@endcan
</x-admin.page-heading>
<x-admin.feedback/>
<section class="section">
    <div class="row">
        <div class="col-12">

            <div class="card shadow-sm">
                <div class="card-body">

                    <form method="GET" class="row g-2 admin-filter-toolbar" aria-label="Filter Insights">
                        <div class="col-sm-5">
                            <label for="insight-category" class="form-label">Category</label>
                            <select id="insight-category" name="category" class="form-select">
                                <option value="">All categories</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label for="insight-status" class="form-label">Status</label>
                            <select id="insight-status" name="status" class="form-select">
                                <option value="">All statuses</option>
                                @foreach(['published', 'draft', 'archived'] as $status)
                                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-3 align-self-end d-flex gap-2">
                            <button class="btn btn-primary">Apply</button>
                            <a class="btn btn-outline-secondary" href="{{ route('insights.index') }}">Reset</a>
                        </div>
                    </form>

                    <!-- Responsive table -->
                    <x-admin.table-region label="Insights & Company News">
<table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Title</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Author</th>
                                    <th scope="col">Tags</th>
                                    <th scope="col">Image</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Views</th>
                                    <th scope="col">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($insights as $insight)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td><a href="{{ route('admin.insights.read', $insight) }}">{{ $insight->title }}</a></td>
                                        <td>{{ $insight->category->name ?? '-' }}</td>
                                        <td>{{ $insight->author ?? '-' }}</td>
                                        <td>
                                            @foreach($insight->tags as $tag)
                                                <span class="badge bg-secondary">{{ $tag->name }}</span>
                                            @endforeach
                                        </td>
                                        <td>
                                            @if($insight->featured_image)
                                                <img src="{{ asset('storage/'.$insight->featured_image) }}" 
                                                     alt="Featured Image" style="width: 80px; border-radius: 5px;">
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge 
                                                {{ $insight->status == 'published' ? 'bg-success' : ($insight->status == 'draft' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                                {{ ucfirst($insight->status) }}
                                            </span>
                                        </td>
                                        <td>{{ $insight->view_count }}</td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                @if(auth()->user()->can('insights.update') && ($insight->status !== 'published' || auth()->user()->can('insights.publish')))
                                                <a href="{{ route('insights.edit', $insight->id) }}" class="btn btn-sm btn-outline-primary" aria-label="Edit insight">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                                @endif
                                                @if(auth()->user()->can('insights.delete') && ($insight->status !== 'published' || auth()->user()->can('insights.publish')))
                                                <form action="{{ route('insights.destroy', $insight->id) }}" 
                                                      method="POST" 
                                                      onsubmit="return confirm('Are you sure you want to delete this insight?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete insight">
                                                        <i class="bi bi-trash3"></i>
                                                    </button>
                                                </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center">No insights found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
</x-admin.table-region>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-end">
                        {{ $insights->appends(request()->only('category', 'status'))->links('pagination::bootstrap-5') }}
                    </div>

                </div>
            </div>

        </div>
    </div>
</section>


</x-admin-layout>
