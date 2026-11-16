<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyDetails;
use App\Rules\MapEmbed;
use App\Rules\SafeLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CompanyDetailController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $company = CompanyDetails::first(); // get the single record if exists

        return view('admin.company_setting.index', compact('company'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $company = CompanyDetails::first();

        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'brand_name' => 'nullable|string|max:255',
            'logo_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048',
            'favicon_path' => 'nullable|image|mimes:ico,png,jpg,gif|extensions:ico,png,jpg,gif|max:1024',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'map_embed' => ['nullable', 'max:2048', new MapEmbed],
            'facebook' => ['nullable', 'max:2048', new SafeLink],
            'tiktok' => ['nullable', 'max:2048', new SafeLink],
            'instagram' => ['nullable', 'max:2048', new SafeLink],
            'youtube' => ['nullable', 'max:2048', new SafeLink],
            'operating_hour' => 'nullable|string|max:255',
        ]);

        // Handle logo upload
        if ($request->hasFile('logo_path')) {
            if ($company && $company->logo_path && Storage::disk('public')->exists($company->logo_path)) {
                Storage::disk('public')->delete($company->logo_path);
            }
            $validated['logo_path'] = $request->file('logo_path')->store('company', 'public');
        }

        // Handle favicon upload
        if ($request->hasFile('favicon_path')) {
            if ($company && $company->favicon_path && Storage::disk('public')->exists($company->favicon_path)) {
                Storage::disk('public')->delete($company->favicon_path);
            }
            $validated['favicon_path'] = $request->file('favicon_path')->store('company', 'public');
        }

        // Update existing or create new if none exists
        if ($company) {
            $company->update($validated);
        } else {
            CompanyDetails::create($validated);
        }

        return redirect()->back()->with('success', 'Company profile saved successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
