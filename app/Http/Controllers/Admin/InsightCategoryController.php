<?php

namespace App\Http\Controllers\Admin;

use App\Models\InsightCategory;

class InsightCategoryController extends InsightTaxonomyController
{
    protected string $base = 'categories';

    protected string $label = 'Category';

    protected string $model = InsightCategory::class;

    public function index()
    {
        return view('admin.categories.index', [
            'category' => InsightCategory::withCount('insights')->get(),
        ]);
    }
}
