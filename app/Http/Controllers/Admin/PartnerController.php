<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PartnerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.partners.index', [
            'partner' => Partner::all(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.partners.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        request()->validate([
            'partner_name' => ('required'),
            'file_path' => ('required|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048'),
        ]);

        Partner::create([
            'partner_name' => request('partner_name'),
            'file_path' => request('file_path')->store('partner_images', 'public'),
        ]);

        return redirect('/admin/partners')->with('success', 'Created successfully!');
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
        return view('admin.partners.edit', [
            'partner' => Partner::findOrFail($id),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Partner $partner)
    {
        request()->validate([
            'partner_name' => 'required',
            'file_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048',
        ]);

        // Check if a new file is uploaded
        if (request()->hasFile('file_path')) {
            // Delete old image if it exists
            if ($partner->file_path && Storage::disk('public')->exists($partner->file_path)) {
                Storage::disk('public')->delete($partner->file_path);
            }

            // Store the new image
            $filePath = request('file_path')->store('partner_images', 'public');
        } else {
            $filePath = $partner->file_path; // Keep existing file if no new file is uploaded
        }

        $partner->update([
            'partner_name' => request('partner_name'),
            'file_path' => $filePath,
        ]);

        return redirect('/admin/partners')->with('success', 'Updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $partner = Partner::findOrFail($id);

        // Delete the associated file if it exists
        if ($partner->file_path && Storage::disk('public')->exists($partner->file_path)) {
            Storage::disk('public')->delete($partner->file_path);
        }

        $partner->delete();

        return redirect('/admin/partners')->with('success', 'Partner deleted successfully.');
    }
}
