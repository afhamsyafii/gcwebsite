<x-admin-layout>

<main id="main" class="main">

<div class="pagetitle">
  <h1>Products</h1>
</div><!-- End Page Title -->

<section class="section">
  <div class="row">
    <div class="col-lg-12">

      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Products</h5>
          @can('products.create')
<a href="{{ route('products.create') }}" class="btn btn-primary">
            <i class="bi bi-plus me-1"></i> Create new
          </a>
@endcan

          <!-- Table with stripped rows -->
          <table class="table datatable">
            <thead>
              <tr>
                <th>#</th>
                <th>Product Name</th>
                <th>Product Type</th>
                <th>Product Description</th>
                <th>Product URL</th>
                <th>Image</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
            @foreach ($product as $products)
              <tr>
                <td class="align-middle">{{ $loop->iteration }}</td>
                <td class="align-middle">{{ $products['product_name'] }}</td>
                <td class="align-middle">{{ $products['product_type'] }}</td>
                <td class="align-middle">{{ $products['product_group'] }}</td>
                <td class="align-middle">{{ $products['product_url'] }}</td>
                <td class="align-middle"><img style="width:100px;"src="{{ asset('storage/' . $products->file_path) }}"></td>
                <td class="align-middle">
                  @can('products.update')
<a href="/admin/products/{{ $products->id }}/edit" class="btn btn-info">
                    <i class="bi bi-pencil text-white"></i>
                  </a>
@endcan
                  <a href="/admin/products/{{ $products->id }}/pricing" class="btn btn-success">
                    <i class="bi bi-coin text-white"></i>
                  </a>
                  @can('products.delete')
<form action="/admin/products/{{ $products->id }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this content?');">
                  @csrf
                  @method('DELETE')
<input type="hidden" name="_version" value="{{ \App\Services\Website\Administration::version($products) }}">
                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash3"></i></button>
                  </form>
@endcan
                  
                </td>
              </tr>
            @endforeach
              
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