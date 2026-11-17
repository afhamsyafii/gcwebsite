<x-admin-layout>
<main id="main" class="main">

<div class="pagetitle">
    <h1>Insights</h1>
</div><!-- End Page Title -->

<section class="section">
    <div class="row">
        <div class="col-12">

            <div class="card shadow-sm">
                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title mb-0">All Insights</h5>
                        @can('insights.create')
<a href="{{ route('insights.create') }}" class="btn btn-primary">
                            + Create Insight
                        </a>
@endcan
                    </div>

                    <!-- Alerts for success/error -->
                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <!-- Responsive table -->
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Author</th>
                                    <th>Tags</th>
                                    <th>Image</th>
                                    <th>Status</th>
                                    <th>Views</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($insights as $insight)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $insight->title }}</td>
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
                                                <a href="{{ route('insights.edit', $insight->id) }}" class="btn btn-sm btn-info">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                                @endif
                                                @if(auth()->user()->can('insights.delete') && ($insight->status !== 'published' || auth()->user()->can('insights.publish')))
                                                <form action="{{ route('insights.destroy', $insight->id) }}" 
                                                      method="POST" 
                                                      onsubmit="return confirm('Are you sure you want to delete this insight?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">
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
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-end">
                        {{ $insights->links() }}
                    </div>

                </div>
            </div>

        </div>
    </div>
</section>

</main>
</x-admin-layout>