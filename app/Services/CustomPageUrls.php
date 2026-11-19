<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CustomPageUrls
{
    public function paths(Page $page): array
    {
        return array_unique(['/page/'.$page->slug, '/pages/'.$page->slug, $page->full_url]);
    }

    public function available(Page $page): void
    {
        if (Page::withTrashed()->where('slug', $page->slug)->when($page->exists, fn ($q) => $q->whereKeyNot($page->id))->exists()) {
            throw ValidationException::withMessages(['slug' => 'This page URL is already reserved.']);
        }
        if (DB::table('custom_page_urls')->whereIn('path', $this->paths($page))->when($page->exists, fn ($q) => $q->where('page_id', '!=', $page->id))->exists()) {
            throw ValidationException::withMessages(['slug' => 'This URL belongs to an existing page or its history.']);
        }
    }

    public function remember(Page $page, array $oldPaths): void
    {
        foreach ($oldPaths as $path) {
            if (strlen($path) > 512) {
                throw ValidationException::withMessages(['slug' => 'The old URL needs a reviewed migration before it can be changed.']);
            }
            $owner = DB::table('custom_page_urls')->where('path', $path)->value('page_id');
            if ($owner && (int) $owner !== $page->id) {
                throw ValidationException::withMessages(['slug' => 'Conflicting URL history requires review.']);
            }
            DB::table('custom_page_urls')->updateOrInsert(['path' => $path], ['page_id' => $page->id]);
        }
        // Exact local URLs only. External URLs and raw evidence are not rewritten.
        MenuItem::whereIn('url', $oldPaths)->update(['url' => $page->full_url]);
    }

    public function groupAvailable(string $slug, ?int $id = null): void
    {
        if (PageGroup::where('slug', $slug)->when($id, fn ($q) => $q->whereKeyNot($id))->exists()) {
            throw ValidationException::withMessages(['slug' => 'This group URL is already in use.']);
        }
    }
}
