<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Security\Rbac;
use App\Services\Website\Administration;
use App\Services\Website\ProcessingFailure;
use App\Services\Website\PublicImageUploads;
use App\Support\SafeUrls;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.products.index', [
            'product' => Product::all(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.products.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'product_name' => 'required|string|max:255',
            'product_type' => 'required|string|max:255',
            'product_group' => 'required|string|max:255',
            'product_desc' => 'required|string',
            'product_url' => ['nullable', 'max:255', function ($attribute, $value, $fail) {
                if (! SafeUrls::product($value)) {
                    $fail('Invalid product URL.');
                }
            }],

            'features' => 'required|array|min:1',
            'features.*.feature_title' => 'required|string|max:255',

            'file_path' => 'required|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048',
        ]);

        return $this->persist($request);
    }

    private function persist(Request $request, ?Product $product = null)
    {
        $prepared = [];
        $uploads = app(PublicImageUploads::class);
        try {
            $prepared = $uploads->prepare($request->hasFile('file_path') ? ['file_path' => $request->file('file_path')] : [], ['file_path' => 'product_logo']);
            Rbac::mutate(function () use ($request, $product, $prepared) {
                $actor = Administration::actor($request->user(), (string) $request->session()->get('auth_version'), $product ? 'products.update' : 'products.create');
                $current = $product ? Product::whereKey($product->id)->lockForUpdate()->firstOrFail() : new Product;
                if ($product) {
                    abort_unless(hash_equals(Administration::version($current), $request->input('_version')), 409, 'Product changed. Reload before saving.');
                }
                $values = $request->only(['product_name', 'product_type', 'product_group', 'product_desc', 'product_url']);
                if (! $product || $request->has('status')) {
                    $values['status'] = $product ? $request->boolean('status') : true;
                }
                $current->fill($values + $prepared)->save();
                $current->features()->delete();
                foreach ($request->features as $index => $feature) {
                    $current->features()->create(['feature_title' => $feature['feature_title'], 'sort_order' => $index]);
                }
                Rbac::audit($product ? 'product.updated' : 'product.created', 'product:'.$current->id, [], $actor->id);
            });
        } catch (\Throwable $e) {
            $uploads->discard($prepared);
            if ($e instanceof ProcessingFailure || $e instanceof QueryException) {
                return response()->json(['message' => 'Product could not be saved. Existing images have been retained.'], 503);
            }
            throw $e;
        }

        return redirect('/admin/products')
            ->with('success', 'Product saved successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        return redirect()->route('products.index')->withFragment('product-'.$product->id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product)
    {
        $product->load('features');

        return view('admin.products.edit', compact('product'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        $request->validate([
            '_version' => 'required|string|size:64',
            'status' => 'sometimes|boolean',
            'product_name' => 'required|string|max:255',
            'product_type' => 'required|string|max:255',
            'product_group' => 'required|string|max:255',
            'product_desc' => 'required|string',
            'product_url' => ['nullable', 'max:255', function ($attribute, $value, $fail) {
                if (! SafeUrls::product($value)) {
                    $fail('Invalid product URL.');
                }
            }],

            'features' => 'required|array|min:1',
            'features.*.feature_title' => 'required|string|max:255',

            'file_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048',
        ]);

        return $this->persist($request, $product);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        $request->validate(['_version' => 'required|string|size:64']);
        Rbac::mutate(function () use ($request, $id) {
            $actor = Administration::actor($request->user(), (string) $request->session()->get('auth_version'), 'products.delete');
            $product = Product::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals(Administration::version($product), $request->input('_version')), 409, 'Product changed. Reload before deleting.');
            $product->delete(); // Preserve retired public files for reviewed reconciliation.
            Rbac::audit('product.deleted', 'product:'.$id, [], $actor->id);
        });

        return redirect('/admin/products')->with('success', 'Product deleted successfully.');
    }
}
