<?php

namespace App\Http\Controllers\Admin;

use App\Models\InsightTag;

class TagController extends InsightTaxonomyController
{
    protected string $base = 'tags';

    protected string $label = 'Tag';

    protected string $model = InsightTag::class;

    public function index()
    {
        return view('admin.tags.index', ['tags' => InsightTag::latest()->get()]);
    }
}
