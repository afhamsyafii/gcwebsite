<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\SafeUrls;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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

        DB::transaction(function () use ($request) {

            $imagePath = $request->file('file_path')
                ->store('product_logo', 'public');

            $product = Product::create([
                'product_name' => $request->product_name,
                'product_type' => $request->product_type,
                'product_group' => $request->product_group,
                'product_desc' => $request->product_desc,
                'product_url' => $request->product_url,
                'file_path' => $imagePath,
                'status' => true,
            ]);

            foreach ($request->features as $index => $feature) {
                $product->features()->create([
                    'feature_title' => $feature['feature_title'],
                    'sort_order' => $index,
                ]);
            }
        });

        return redirect('/admin/products')
            ->with('success', 'Product created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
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

        DB::transaction(function () use ($request, $product) {

            if ($request->hasFile('file_path')) {

                if ($product->file_path && Storage::disk('public')->exists($product->file_path)) {
                    Storage::disk('public')->delete($product->file_path);
                }

                $filePath = $request->file('file_path')
                    ->store('product_logo', 'public');
            } else {
                $filePath = $product->file_path;
            }

            $product->update([
                'product_name' => $request->product_name,
                'product_type' => $request->product_type,
                'product_group' => $request->product_group,
                'product_desc' => $request->product_desc,
                'product_url' => $request->product_url,
                'file_path' => $filePath,
            ]);

            $product->features()->delete();

            foreach ($request->features as $index => $feature) {
                $product->features()->create([
                    'feature_title' => $feature['feature_title'],
                    'sort_order' => $index,
                ]);
            }
        });

        return redirect('/admin/products')
            ->with('success', 'Product updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $product = Product::findOrFail($id);

        // Delete the associated file if it exists
        if ($product->file_path && Storage::disk('public')->exists($product->file_path)) {
            Storage::disk('public')->delete($product->file_path);
        }

        $product->delete();

        return redirect('/admin/products')->with('success', 'Product deleted successfully.');
    }
}
