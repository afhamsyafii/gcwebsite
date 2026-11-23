<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Accomplishment;
use Illuminate\Support\Facades\Storage;

class AccomplishmentController extends Controller
{
    public function index()
    {
        return view('admin.accomplishments.index', [
            'accomplishments' => Accomplishment::all(), // Replace with actual accomplishment data retrieval
        ]);
    }

    public function create()
    {
        return view('admin.accomplishments.create');
    }
    public function store(Request $request)
    {
        // Validate and store the new accomplishment
        request()->validate([
            'accomplishment_name' => 'required|string|max:255',
            'desc' => 'string',
            'file_path' => 'required|file|mimes:jpg,jpeg,png,svg|extensions:jpg,jpeg,png,svg|max:4096',
            'award_date' => 'required|date',
            'award_by' => 'string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        Accomplishment::create([
            'accomplishment_name' => $request->input('accomplishment_name'),
            'desc' => $request->input('desc'),
            'file_path' => $request->file('file_path')->store('accomplishments_files', 'public'),
            'award_date' => $request->input('award_date'),
            'award_by' => $request->input('award_by'),
            'is_active' => $request->input('is_active', true),
            'sort_order' => $request->input('sort_order', 1),
        ]);

        return redirect('/admin/accomplishments')->with('success', 'Accomplishment created successfully.');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $accomplishment = Accomplishment::findOrFail($id);
        return view('admin.accomplishments.edit', compact('accomplishment'));
    }

    public function update(Request $request, string $id)
    {
        // Validate and update the accomplishment
        request()->validate([
            'accomplishment_name' => 'required|string|max:255',
            'desc' => 'string',
            'file_path' => 'nullable|file|mimes:jpg,jpeg,png,svg|extensions:jpg,jpeg,png,svg|max:4096',
            'award_date' => 'required|date',
            'award_by' => 'string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $accomplishment = Accomplishment::findOrFail($id);

        // If a new file is uploaded, delete the old one and store the new one
        if ($request->hasFile('file_path')) {
            Storage::disk('public')->delete($accomplishment->file_path);
            $accomplishment->file_path = $request->file('file_path')->store('accomplishments_files', 'public');
        }

        $accomplishment->update([
            'accomplishment_name' => $request->input('accomplishment_name'),
            'desc' => $request->input('desc'),
            'award_date' => $request->input('award_date'),
            'award_by' => $request->input('award_by'),
            'is_active' => $request->input('is_active', true),
            'sort_order' => $request->input('sort_order', 1),
        ]);

        return redirect('/admin/accomplishments')->with('success', 'Accomplishment updated successfully.');
    }

    public function destroy(string $id)
    {
        $accomplishment = Accomplishment::findOrFail($id);
        Storage::disk('public')->delete($accomplishment->file_path);
        $accomplishment->delete();

        return redirect('/admin/accomplishments')->with('success', 'Accomplishment deleted successfully.');
    }
}
