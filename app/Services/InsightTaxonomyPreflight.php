<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class InsightTaxonomyPreflight
{
    public function issues(): array
    {
        $issues = [];
        foreach (['insight_categories', 'insight_tags'] as $table) {
            $duplicates = DB::table($table)->selectRaw('MIN(id) as first_id, COUNT(*) as records')
                ->groupBy('name')->havingRaw('COUNT(*) > 1')->orderBy('first_id')->limit(25)->get();
            foreach ($duplicates as $group) {
                $issues[] = "$table duplicate-name group starting at ID {$group->first_id} ({$group->records} rows)";
            }
        }
        foreach ([
            ['insights', 'category_id', 'insight_categories'],
            ['insight_pivot_tags', 'insight_id', 'insights'],
            ['insight_pivot_tags', 'tag_id', 'insight_tags'],
        ] as [$child, $key, $parent]) {
            $orphans = DB::table($child.' as child')->leftJoin($parent.' as parent', 'child.'.$key, '=', 'parent.id')
                ->whereNull('parent.id')->orderBy('child.id')->limit(25)->pluck('child.id');
            foreach ($orphans as $id) {
                $issues[] = "$child ID $id has no matching $parent record for $key";
            }
        }

        $duplicatePivots = DB::table('insight_pivot_tags')->selectRaw('MIN(id) as first_id, COUNT(*) as records')
            ->groupBy('insight_id', 'tag_id')->havingRaw('COUNT(*) > 1')->orderBy('first_id')->limit(25)->get();
        foreach ($duplicatePivots as $group) {
            $issues[] = "insight_pivot_tags duplicate assignment group starting at ID {$group->first_id} ({$group->records} rows)";
        }

        return $issues;
    }
}
