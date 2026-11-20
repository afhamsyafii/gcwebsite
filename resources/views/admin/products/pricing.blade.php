<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>Pricing for: {{ $product->product_name }}</x-slot:title>
    <a href="{{ route('products.index') }}" class="btn btn-secondary btn-sm mt-2">Back to Products</a>
</x-admin.page-heading>
    <section class="section mt-3">
        <div class="row">
            <div class="col-12">

                <!-- Validation Errors -->
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @can('products.create')
                <!-- Add New Pricing -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Add New Pricing</h5>
                        <form action="{{ route('pricing.store', $product->id) }}" method="POST">
                            @csrf
                            <div class="row mb-2">
                                <div class="col-md-4">
                                    <input type="text" name="pricing_name" class="form-control" placeholder="Pricing Name" required>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" name="price" class="form-control" placeholder="Price" step="0.01" required>
                                </div>
                                <div class="col-md-2">
                                    <select name="pricing_duration" class="form-select" required>
                                        <option value="">Duration</option>
                                        <option value="month">Per Month</option>
                                        <option value="year">Per Year</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <textarea  name="pricing_details" class="form-control" placeholder="Pricing Details (optional)"></textarea>
                                </div>
                                <div class="col-md-1">
                                    <button type="submit" class="btn btn-primary">Add</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                @endcan

                <!-- Existing Pricing Table -->
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Existing Pricing Plans</h5>
                        <x-admin.table-region label="Records">
<table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th scope="col">Name</th>
                                    <th scope="col">Price</th>
                                    <th scope="col">Duration</th>
                                    <th scope="col">Details</th>
                                    <th scope="col">Popular</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pricing as $p)
                                    <tr>
                                        @can('products.update')
                                            <td><input form="pricing-update-{{ $p->id }}" type="text" name="pricing_name" value="{{ $p->pricing_name }}" class="form-control" required></td>
                                            <td><input form="pricing-update-{{ $p->id }}" type="number" name="price" value="{{ $p->price }}" step="0.01" class="form-control" required></td>
                                            <td>
                                                <select form="pricing-update-{{ $p->id }}" name="pricing_duration" class="form-select" required>
                                                    <option value="month" {{ $p->pricing_duration == 'month' ? 'selected' : '' }}>Per Month</option>
                                                    <option value="year" {{ $p->pricing_duration == 'year' ? 'selected' : '' }}>Per Year</option>
                                                </select>
                                            </td>
                                            <td><textarea form="pricing-update-{{ $p->id }}" name="pricing_details"  class="form-control">{{ $p->pricing_details }}</textarea></td>
                                            <td>
                                                <input form="pricing-update-{{ $p->id }}" type="radio" name="is_popular" value="1" {{ $p->is_popular ? 'checked' : '' }}>
                                            </td>
                                            <td>
                                                <select form="pricing-update-{{ $p->id }}" name="status" class="form-select">
                                                    <option value="1" {{ $p->status ? 'selected' : '' }}>Active</option>
                                                    <option value="0" {{ !$p->status ? 'selected' : '' }}>Inactive</option>
                                                </select>
                                            </td>
                                        @else
                                            <td>{{ $p->pricing_name }}</td>
                                            <td>{{ $p->price }}</td>
                                            <td>{{ $p->pricing_duration }}</td>
                                            <td>{{ $p->pricing_details }}</td>
                                            <td>{{ $p->is_popular ? 'Yes' : 'No' }}</td>
                                            <td>{{ $p->status ? 'Active' : 'Inactive' }}</td>
                                        @endcan
                                            <td class="d-flex">
                                                @can('products.update')
                                                <form id="pricing-update-{{ $p->id }}" action="{{ route('pricing.update', $p->id) }}" method="POST">
                                                    @csrf @method('PUT')
                                                <button type="submit" class="btn btn-success btn-sm me-1">Update</button>
                                        </form>
                                                @endcan
                                                @can('products.delete')
                                                <form action="{{ route('pricing.destroy', $p->id) }}" method="POST" onsubmit="return confirm('Delete this pricing?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                                </form>
                                                @endcan
                                            </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
</x-admin.table-region>
                        @if($pricing->isEmpty())
                            <p class="text-muted">No pricing plans added yet.</p>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </section>

</x-admin-layout>
