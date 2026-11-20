<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Models\SeoEntry;
use App\Models\SeoSetting;
use App\Services\Seo\ContentCatalog;
use App\Services\Seo\MetadataText;
use App\Services\Seo\SeoAdministration;
use App\Services\Seo\SeoDiagnostics;
use App\Services\Seo\SeoManager;
use App\Services\Seo\SocialImage;
use App\Services\Seo\StructuredData;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function index(Request $request, ContentCatalog $catalog, SeoManager $seo)
    {
        $rows = [];
        foreach ($catalog->all() as $content) {
            $meta = $seo->resolve($content, false, false);
            $issues = app(SeoDiagnostics::class)->issues($content, $meta, $seo->override($content['reference']), $seo);
            if (! $request->filled('search') || str_contains(mb_strtolower(($content['title'] ?? 'Homepage').' '.$content['path']), mb_strtolower((string) $request->string('search')))) {
                $rows[] = compact('content', 'meta', 'issues');
            }
        }
        $page = max(1, (int) $request->query('page', 1));

        return view('admin.seo.index', [
            'rows' => new LengthAwarePaginator(array_slice($rows, ($page - 1) * 30, 30), count($rows), 30, $page, ['path' => $request->url(), 'query' => $request->query()]),
        ]);
    }

    public function settings(SeoManager $seo)
    {
        return view('admin.seo.settings', ['values' => $seo->settings(), 'version' => SeoAdministration::version(SeoSetting::find(1))]);
    }

    public function saveSettings(Request $request, SeoAdministration $administration)
    {
        $data = $request->validate([
            'site_name' => 'required|string|max:120', 'canonical_domain' => ['required', Rule::in([SeoManager::ORIGIN])],
            'default_title' => 'required|string|max:200', 'default_description' => 'required|string|max:500',
            'default_image' => 'nullable|string|max:2048', 'organization_name' => 'required|string|max:200',
            'organization_logo' => 'nullable|string|max:2048', 'social_profiles' => 'nullable|string|max:8000',
            'google_verification' => 'nullable|regex:/^[A-Za-z0-9_-]+$/|max:255', 'bing_verification' => 'nullable|regex:/^[A-Za-z0-9_-]+$/|max:255',
            'indexable' => 'required|boolean', 'follow' => 'required|boolean', 'sitemap_enabled' => 'required|boolean',
            'sitemap_size' => 'required|integer|min:1|max:5000', '_version' => 'required|string|size:64',
        ]);
        foreach (['site_name', 'default_title', 'default_description', 'organization_name'] as $field) {
            $data[$field] = MetadataText::plain($data[$field]);
            if ($data[$field] === '') {
                throw ValidationException::withMessages([$field => 'Provide nonempty text.']);
            }
        }
        $data['social_profiles'] = array_values(array_filter(array_map('trim', preg_split('/\R/', $data['social_profiles'] ?? ''))));
        foreach ($data['social_profiles'] as $url) {
            if (! SeoManager::httpsUrl($url)) {
                throw ValidationException::withMessages(['social_profiles' => 'Use one HTTPS profile URL per line without credentials.']);
            }
        }
        $this->images($data, ['default_image', 'organization_logo']);
        $version = $data['_version'];
        unset($data['_version']);
        $administration->save($request->user(), (string) $request->session()->get('auth_version'), null, $data, $version);

        return redirect()->route('seo.settings')->with('success', 'Global SEO settings saved. Verification must be completed with the search provider.');
    }

    public function edit(string $reference, ContentCatalog $catalog, SeoManager $seo)
    {
        $content = $catalog->find($reference);
        abort_unless($content, 404);

        return view('admin.seo.edit', ['content' => $content, 'values' => $seo->override($reference), 'types' => app(StructuredData::class)->types($content), 'version' => SeoAdministration::version(SeoEntry::where('reference', $reference)->first())]);
    }

    public function saveEntry(Request $request, string $reference, ContentCatalog $catalog, SeoManager $seo, SeoAdministration $administration)
    {
        $content = $catalog->find($reference);
        abort_unless($content, 404);
        $data = $request->validate([
            'title' => 'nullable|string|max:200', 'description' => 'nullable|string|max:500',
            'canonical' => 'nullable|string|max:2048', 'og_title' => 'nullable|string|max:200', 'og_description' => 'nullable|string|max:500',
            'image' => 'nullable|string|max:2048', 'indexable' => 'required|boolean', 'follow' => 'required|boolean', 'sitemap' => 'required|boolean',
            'schema_type' => ['nullable', Rule::in(app(StructuredData::class)->types($content))], 'service_type' => 'nullable|string|max:200',
            '_version' => 'required|string|size:64',
        ]);
        if (! empty($data['canonical']) && $seo->canonical($data['canonical'], $content['path']) !== $data['canonical']) {
            throw ValidationException::withMessages(['canonical' => 'Use an HTTPS URL on goldcheers.com.my, without credentials, port, query, fragment, encoded paths or traversal.']);
        }
        foreach (['title', 'description', 'og_title', 'og_description', 'service_type'] as $field) {
            $data[$field] = MetadataText::plain($data[$field] ?? null);
        }
        $this->images($data, ['image']);
        $version = $data['_version'];
        unset($data['_version']);
        $administration->save($request->user(), (string) $request->session()->get('auth_version'), $reference, array_filter($data, fn ($v) => $v !== null && $v !== ''), $version);

        return redirect()->route('seo.edit', $reference)->with('success', 'Page SEO saved.');
    }

    private function images(array $data, array $fields): void
    {
        foreach ($fields as $field) {
            if (! empty($data[$field]) && ! app(SocialImage::class)->resolve([$data[$field]], SeoManager::ORIGIN)) {
                throw ValidationException::withMessages([$field => 'Use an existing public corporate raster image (/img/, /storage/ or eligible /knowledge-center/media/). External, restricted and unpublished images are not supported.']);
            }
        }
    }
}
