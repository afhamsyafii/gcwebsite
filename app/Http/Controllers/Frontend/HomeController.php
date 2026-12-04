<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Accomplishment;
use App\Models\Insight;
use App\Models\Institution;
use App\Models\Partner;
use App\Models\Product;
use App\Models\Service;
use App\Services\Insights\Presentation;
use App\Services\Website\OrganisationLogoFiles;
use App\Support\PublicImages;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Presentation $presentation): View
    {
        $partners = $this->logos(Partner::orderBy('id')->get(['partner_name as name', 'file_path']), organisation: true);
        $awards = $this->logos(Accomplishment::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['accomplishment_name as name', 'file_path']));
        $institutions = $this->logos(Institution::orderBy('id')->get(['institution_name as name', 'file_path']), organisation: true);

        $services = Service::orderBy('id')->limit(3)->get([
            'id', 'file_path', 'service_title', 'service_desc', 'service_slug',
        ]);

        // The catalog has no flagship flag. The first active product in ID order fills that slot.
        $products = Product::active()
            ->with(['features' => fn ($features) => $features->orderBy('id')])
            ->orderBy('id')->limit(5)
            ->get(['id', 'product_name', 'product_type', 'product_desc', 'product_url', 'file_path']);

        $insights = Insight::published()
            ->with('category:id,name')
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id')
            ->limit(4)
            ->get(['id', 'slug', 'author', 'title', 'content', 'featured_image', 'category_id', 'published_at', 'created_at']);

        return view('frontend.home', [
            'hero' => config('homepage.hero'),
            'partners' => $partners,
            'awards' => $awards,
            'institutions' => $institutions,
            'services' => $services,
            'products' => $products,
            'featuredInsight' => $insights->first(),
            'secondaryInsights' => $insights->skip(1),
            'presentation' => $presentation,
        ]);
    }

    private function logos(Collection $records, bool $organisation = false): Collection
    {
        return $records->map(function ($record) use ($organisation) {
            $url = $organisation ? OrganisationLogoFiles::url($record->file_path) : PublicImages::availableUrl($record->file_path);

            return $url ? ['name' => $record->name, 'url' => $url] : null;
        })->filter();
    }
}
