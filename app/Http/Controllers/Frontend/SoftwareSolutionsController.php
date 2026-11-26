<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class SoftwareSolutionsController extends Controller
{
    public function __invoke(): View
    {
        $products = Product::active()
            ->with([
                'features' => fn ($features) => $features->orderBy('id'),
                'pricing' => fn ($pricing) => $pricing->active()->orderBy('id'),
            ])
            ->orderBy('id')
            ->get()
            ->map(function (Product $product) {
                $category = Str::squish($product->product_type ?? '');
                $category = $category === '' ? 'Uncategorised' : $category;

                return ['product' => $product, 'category' => $category, 'categoryKey' => Str::lower($category)];
            });

        return view('frontend.product', [
            'products' => $products,
            'categories' => $products->unique('categoryKey')->sortBy('category', SORT_NATURAL | SORT_FLAG_CASE),
        ]);
    }
}
