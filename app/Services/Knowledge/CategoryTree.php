<?php

namespace App\Services\Knowledge;

use App\Models\KnowledgeCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryTree
{
    public function save(KnowledgeCategory $category, array $attributes): KnowledgeCategory
    {
        return DB::transaction(function () use ($category, $attributes) {
            $records = KnowledgeCategory::orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $category->fill($attributes);
            $key = $category->id ?? 'new';
            $records->put($key, $category);
            foreach ($records as $id => $record) {
                $seen = [];
                $cursor = $id;
                while ($cursor !== null) {
                    if (isset($seen[$cursor]) || count($seen) >= 3 || ! isset($records[$cursor])) {
                        throw ValidationException::withMessages(['parent_id' => 'Choose a parent without cycles and keep the entire category tree within three levels.']);
                    }
                    $seen[$cursor] = true;
                    $cursor = $records[$cursor]->parent_id;
                }
            }
            $category->save();

            return $category;
        });
    }
}
