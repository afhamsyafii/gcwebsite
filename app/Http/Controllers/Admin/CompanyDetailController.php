<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\BrandingImage;
use App\Rules\MapEmbed;
use App\Rules\SafeLink;
use App\Services\Branding\CompanyProfile;
use App\Services\Website\ProcessingFailure;
use Illuminate\Http\Request;

class CompanyDetailController extends Controller
{
    public function index()
    {
        return view('admin.company_setting.index', ['company' => app(CompanyProfile::class)->current()]);
    }

    public function update(Request $r)
    {
        $snapshot = $r->user();
        $epoch = (string) $r->session()->get('auth_version');
        try {
            $data = $r->validate([
                '_version' => ['required', 'string', 'regex:/^(?:new|[a-f0-9]{64})$/D'],
                'company_name' => 'required|string|max:255', 'brand_name' => 'nullable|string|max:255',
                'logo_path' => ['bail', 'nullable', 'file', new BrandingImage('logo_path')],
                'favicon_path' => ['bail', 'nullable', 'file', new BrandingImage('favicon_path')],
                'meta_description' => 'nullable|string', 'meta_keywords' => 'nullable|string',
                'email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:50', 'address' => 'nullable|string',
                'map_embed' => ['nullable', 'max:2048', new MapEmbed],
                'facebook' => ['nullable', 'max:2048', new SafeLink], 'tiktok' => ['nullable', 'max:2048', new SafeLink],
                'instagram' => ['nullable', 'max:2048', new SafeLink], 'youtube' => ['nullable', 'max:2048', new SafeLink],
                'operating_hour' => 'nullable|string|max:255',
            ]);
            app(CompanyProfile::class)->save($snapshot, $epoch, $data['_version'], $data, array_filter(['logo_path' => $r->file('logo_path'), 'favicon_path' => $r->file('favicon_path')]));
        } catch (ProcessingFailure) {
            // Generic operational response; no exception, SQL values or filesystem paths.
            return response()->json(['message' => 'Company settings could not be confirmed. Branding files have been retained. Reload and review current settings before retrying.'], 503);
        }

        return redirect()->route('company_setting.index')->with('success', 'Company profile saved successfully. Historical branding files were retained.');
    }
}
