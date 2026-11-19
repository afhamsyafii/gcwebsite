<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Models\SeoEntry;
use App\Models\SeoSetting;
use App\Services\Seo\ContentCatalog;
use App\Services\Seo\SeoDiagnostics;
use App\Services\Seo\SeoManager;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function index(Request $request, ContentCatalog $catalog, SeoManager $seo)
    {
        $seo->overrides();
        $rows = [];
        $titles = [];
        $health = [];
        foreach ($catalog->all() as $content) {
            $meta = $seo->resolve($content, false, false);
            $stored = $seo->overrides()[$content['reference']] ?? [];
            $issues = app(SeoDiagnostics::class)->issues($content, $meta, $stored, $seo);
            $titles[$meta['title']][] = $content['path'];
            if ($issues) {
                $health[$content['path']] = $issues;
            }
            if (! $request->filled('search') || str_contains(strtolower($content['title'].' '.$content['path']), strtolower($request->string('search')->toString()))) {
                $rows[] = ['content' => $content, 'meta' => $meta];
            }
        }
        foreach ($catalog->unavailable() as $content) {
            $health[$content['path']] = ['Published record is not renderable: check its slug, CMS group and uploaded index.html'];
        }
        $duplicates = array_filter($titles, fn ($paths) => count($paths) > 1);
        $page = max(1, (int) $request->query('page', 1));
        $rows = new LengthAwarePaginator(array_slice($rows, ($page - 1) * 30, 30), count($rows), 30, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return view('admin.seo.index', ['settings' => $seo->settings(), 'rows' => $rows, 'health' => $health, 'duplicates' => $duplicates]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'site_name' => 'required|string|max:120',
            'canonical_domain' => ['required', Rule::in(['https://bestie.com.my'])],
            'default_title' => 'required|string|max:200', 'default_description' => 'required|string|max:500',
            'default_image' => 'nullable|url:https|max:2048', 'organization_name' => 'nullable|string|max:200',
            'organization_logo' => 'nullable|url:https|max:2048',
            'social_profiles' => 'nullable|string|max:8000',
            'google_verification' => 'nullable|regex:/^[A-Za-z0-9_-]+$/|max:255',
            'bing_verification' => 'nullable|regex:/^[A-Za-z0-9_-]+$/|max:255',
            'ga4_id' => 'nullable|regex:/^G-[A-Z0-9]+$/|max:40',
            'indexnow_key' => 'nullable|regex:/^[a-zA-Z0-9-]{8,128}$/',
            'indexable' => 'required|boolean', 'follow' => 'required|boolean', 'indexnow_enabled' => 'required|boolean',
        ]);
        $profiles = array_values(array_filter(array_map('trim', preg_split('/\R/', $data['social_profiles'] ?? ''))));
        foreach ($profiles as $url) {
            if (! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_USER) || parse_url($url, PHP_URL_PASS)) {
                throw ValidationException::withMessages(['social_profiles' => 'Use one public HTTPS profile URL per line, without embedded credentials.']);
            }
        }
        if ($data['indexnow_enabled'] && empty($data['indexnow_key'])) {
            throw ValidationException::withMessages(['indexnow_key' => 'A key is required to enable IndexNow.']);
        }
        $data['social_profiles'] = $profiles;
        SeoSetting::updateOrCreate(['id' => 1], ['values' => $data]);

        return back()->with('success', 'SEO settings saved. External verification must be completed with the provider.');
    }

    public function edit(string $reference, ContentCatalog $catalog, SeoManager $seo)
    {
        $content = $catalog->find($reference);
        abort_unless($content, 404);

        return view('admin.seo.edit', ['content' => $content, 'values' => $seo->override($reference)]);
    }

    public function saveEntry(Request $request, string $reference, ContentCatalog $catalog, SeoManager $seo)
    {
        $content = $catalog->find($reference);
        abort_unless($content, 404);
        $data = $request->validate([
            'title' => 'nullable|string|max:200', 'description' => 'nullable|string|max:500',
            'canonical' => 'nullable|url:https|max:2048',
            'og_title' => 'nullable|string|max:200', 'og_description' => 'nullable|string|max:500',
            'image' => 'nullable|url:https|max:2048',
            'indexable' => 'required|boolean', 'follow' => 'required|boolean', 'sitemap' => 'required|boolean',
            'schema_type' => ['nullable', Rule::in(['WebPage', 'BlogPosting', 'Article', 'TechArticle', 'Service', 'MobileApplication', 'SoftwareApplication'])],
            'schema_config' => 'nullable|json|max:8000',
        ]);
        if (! empty($data['canonical']) && $seo->canonical($data['canonical'], $content['path']) !== $data['canonical']) {
            throw ValidationException::withMessages(['canonical' => 'Use a canonical HTTPS URL on bestie.com.my without credentials, query, port, or fragment.']);
        }
        $config = json_decode($data['schema_config'] ?? '{}', true);
        if (! is_array($config) || array_diff(array_keys($config), ['applicationCategory', 'operatingSystem', 'downloadUrl', 'serviceType'])) {
            throw ValidationException::withMessages(['schema_config' => 'Allowed properties: applicationCategory, operatingSystem, downloadUrl, serviceType.']);
        }
        foreach ($config as $key => $value) {
            if (! is_string($value) || strlen($value) > 2048 || ($key === 'downloadUrl' && (! filter_var($value, FILTER_VALIDATE_URL) || parse_url($value, PHP_URL_SCHEME) !== 'https'))) {
                throw ValidationException::withMessages(['schema_config' => 'Use text values and a verified HTTPS downloadUrl.']);
            }
        }
        if (($data['schema_type'] ?? '') === 'BlogPosting' && $content['type'] !== 'blog') {
            throw ValidationException::withMessages(['schema_type' => 'BlogPosting requires a published blog article.']);
        }
        $knowledgeArticleSchema = in_array($data['schema_type'] ?? '', ['Article', 'TechArticle'], true);
        $invalidTechnicalSchema = ($data['schema_type'] ?? '') === 'TechArticle' && ! ($content['model']->is_technical ?? false);
        if ($knowledgeArticleSchema && ($content['type'] !== 'knowledge_article' || $invalidTechnicalSchema)) {
            throw ValidationException::withMessages(['schema_type' => 'Article requires a published knowledge article; TechArticle also requires its technical-content flag.']);
        }
        $data['schema_config'] = $config;
        SeoEntry::updateOrCreate(['reference' => $reference], ['values' => array_filter($data, fn ($value) => $value !== null && $value !== '')]);

        return back()->with('success', 'Page SEO saved.');
    }
}
