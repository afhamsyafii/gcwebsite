<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ProductPricing;
use App\Models\Product;

class ProductPricingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Product $product)
    {
        return view('admin.products.pricing', [
            'product' => $product,
            'pricing' => $product->pricing()->orderBy('id')->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Product $product)
    {
        $validated = $request->validate([
            'pricing_name'      => 'required|string|max:255',
            'price'             => 'required|numeric|min:0',
            'pricing_duration'  => 'required|in:month,year',
            'pricing_details'   => 'nullable',
            'status'            => 'nullable|boolean',
            'is_popular'        => 'nullable|boolean',
        ]);

        // Ensure only one popular plan per product
        if ($request->boolean('is_popular')) {
            $product->pricing()->update(['is_popular' => false]);
        }

        $product->pricing()->create([
            'pricing_name'     => $validated['pricing_name'],
            'price'            => $validated['price'],
            'pricing_duration' => $validated['pricing_duration'],
            'pricing_details'  => $validated['pricing_details'] ?? null,
            'status'           => $request->boolean('status', true),
            'is_popular'       => $request->boolean('is_popular'),
        ]);

        return back()->with('success', 'Pricing added successfully.');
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
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ProductPricing $pricing)
    {
        $validated = $request->validate([
            'pricing_name'      => 'required|string|max:255',
            'price'             => 'required|numeric|min:0',
            'pricing_duration'  => 'required|in:month,year',
            'pricing_details'   => 'nullable',
            'status'            => 'nullable|boolean',
            'is_popular'        => 'nullable|boolean',
        ]);

        // Ensure only one popular plan per product
        if ($request->boolean('is_popular')) {
            ProductPricing::where('product_id', $pricing->product_id)
                ->update(['is_popular' => false]);
        }

        $pricing->update([
            'pricing_name'     => $validated['pricing_name'],
            'price'            => $validated['price'],
            'pricing_duration' => $validated['pricing_duration'],
            'pricing_details'  => $validated['pricing_details'] ?? null,
            'status'           => $request->boolean('status', true),
            'is_popular'       => $request->boolean('is_popular'),
        ]);

        return back()->with('success', 'Pricing updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ProductPricing $pricing)
    {
        $pricing->delete();
        return back()->with('success', 'Pricing deleted successfully.');
    }
}
