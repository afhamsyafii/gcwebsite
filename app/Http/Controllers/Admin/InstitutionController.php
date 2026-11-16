<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Institution;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\In;

class InstitutionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.institutions.index', [
            'institution' => Institution::all(), // Replace with actual institution data retrieval
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.institutions.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validate and store the new institution
        request()->validate([
            'institution_name' => 'required|string|max:255',
            'file_path' => 'required|file|mimes:jpg,jpeg,png,pdf,doc,docx|extensions:jpg,jpeg,png,pdf,doc,docx|max:4096',
        ]);

        Institution::create([
            'institution_name' => $request->input('institution_name'),
            'file_path' => $request->file('file_path')->store('institutions_files', 'public'),
        ]);

        return redirect('/admin/institutions')->with('success', 'Institution created successfully.');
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
        return view('admin.institutions.edit', [
            'institutions' => Institution::findOrFail($id),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Institution $institution)
    {
        request()->validate([
            'institution_name' => 'required',
            'file_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048',
        ]);

        // Check if a new file is uploaded
        if (request()->hasFile('file_path')) {
            // Delete old image if it exists
            if ($institution->file_path && Storage::disk('public')->exists($institution->file_path)) {
                Storage::disk('public')->delete($institution->file_path);
            }

            // Store the new image
            $filePath = request('file_path')->store('institution_images', 'public');
        } else {
            $filePath = $institution->file_path; // Keep existing file if no new file is uploaded
        }

        $institution->update([
            'institution_name' => request('institution_name'),
            'file_path' => $filePath,
        ]);

        return redirect('/admin/institutions')->with('success', 'Updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $institution = Institution::findOrFail($id);

        // Delete the associated file if it exists
        if ($institution->file_path && Storage::disk('public')->exists($institution->file_path)) {
            Storage::disk('public')->delete($institution->file_path);
        }

        $institution->delete();

        return redirect('/admin/institutions')->with('success', 'Institution deleted successfully.');
    }
}
