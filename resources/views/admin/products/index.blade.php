<x-admin-layout>
<x-admin.page-heading description="Manage software products, features and pricing.">
    <x-slot:title>Software Products</x-slot:title>
    @can('products.create')
<a href="{{ route('products.create') }}" class="btn btn-primary">
            <i class="bi bi-plus me-1"></i> Create new
          </a>
@endcan
</x-admin.page-heading>
<x-admin.feedback/>
<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">


          <!-- Table with stripped rows -->
          <x-admin.table-region label="Software Products">
<table class="table datatable">
            <thead>
              <tr>
                <th scope="col">#</th>
                <th scope="col">Product Name</th>
                <th scope="col">Product Type</th>
                <th scope="col">Product Description</th>
                <th scope="col">Product URL</th>
                <th scope="col">Image</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody>
            @foreach ($product as $products)
              <tr id="product-{{ $products->id }}">
                <td class="align-middle">{{ $loop->iteration }}</td>
                <td class="align-middle">{{ $products['product_name'] }}</td>
                <td class="align-middle">{{ $products['product_type'] }}</td>
                <td class="align-middle">{{ $products['product_group'] }}</td>
                <td class="align-middle">{{ $products['product_url'] }}</td>
                <td class="align-middle"><img class="admin-table-image" width="72" height="44" alt="" loading="lazy" src="{{ asset('storage/' . $products->file_path) }}"></td>
                <td class="align-middle">
                  <div class="d-flex flex-wrap align-items-center gap-2">
                  @can('products.update')
<a href="/admin/products/{{ $products->id }}/edit" class="btn btn-sm btn-outline-primary" aria-label="Edit product">
                    <i class="bi bi-pencil"></i>
                  </a>
@endcan
                  <a href="/admin/products/{{ $products->id }}/pricing" class="btn btn-sm btn-outline-secondary">Pricing
                  </a>
                  @can('products.delete')
<form action="/admin/products/{{ $products->id }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this content?');">
                  @csrf
                  @method('DELETE')
<input type="hidden" name="_version" value="{{ \App\Services\Website\Administration::version($products) }}">
                    <button type="submit" class="btn btn-outline-danger" aria-label="Delete product"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                  </form>
@endcan
                  </div>
                </td>
              </tr>
            @endforeach
              
            </tbody>
          </table>
</x-admin.table-region>
          <!-- End Table with stripped rows -->

        </div>
      </div>

      

    </div>
  </div>
</section>



</x-admin-layout>
