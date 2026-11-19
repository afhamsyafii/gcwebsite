<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.services.index', [
            'service' => Service::all(), // Replace with actual service data retrieval
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.services.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        request()->validate([
            'service_title' => 'required|string|max:255',
            'service_desc' => 'required|string|max:255',
            'service_icon' => 'nullable|mimes:jpeg,png,jpg,gif,svg|extensions:jpeg,png,jpg,gif,svg|max:2048',
            'file_path' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|extensions:jpeg,png,jpg,gif,svg|max:2048',
            'service_content' => 'required',
        ]);

        $slug = $request->slug ?? Str::slug($request->service_title);

        Service::create([
            'service_title' => $request->service_title,
            'service_slug' => Str::slug($request->service_title).'-'.uniqid(),
            'service_desc' => $request->service_desc,
            'service_icon' => $request->file('service_icon')?->store('service_icons', 'public'),
            'file_path' => $request->file('file_path') ? $request->file('file_path')->store('service_images', 'public') : null,
            'service_content' => $request->service_content,
        ]);

        return redirect('/admin/services');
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
    public function edit(Service $service)
    {
        return view('admin.services.edit', [
            'services' => $service,
            'service' => Service::all(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Service $service, Request $request)
    {
        request()->validate([
            'service_title' => 'required|string|max:255',
            'service_desc' => 'required|string|max:255',
            'service_icon' => 'nullable|mimes:jpeg,png,jpg,gif,svg|extensions:jpeg,png,jpg,gif,svg|max:2048',
            'file_path' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|extensions:jpeg,png,jpg,gif,svg|max:2048',
            'service_content' => 'required',
        ]);

        // Check if a new file is uploaded
        if (request()->hasFile('file_path')) {
            // Delete old image if it exists
            if ($service->file_path && Storage::disk('public')->exists($service->file_path)) {
                Storage::disk('public')->delete($service->file_path);
            }

            // Store the new image
            $filePath = request('file_path')->store('service_images', 'public');
        } else {
            $filePath = $service->file_path; // Keep existing file if no new file is uploaded
        }

        if (request()->hasFile('service_icon')) {
            // Delete old image if it exists
            if ($service->service_icon && Storage::disk('public')->exists($service->service_icon)) {
                Storage::disk('public')->delete($service->service_icon);
            }

            // Store the new image
            $service_icon = $request->file('service_icon')->store('service_icons', 'public');
        } else {
            $service_icon = $service->service_icon; // Keep existing file if no new file is uploaded
        }

        $slug = $request->slug ?? Str::slug($request->service_title);

        $service->update([
            'service_title' => $request->service_title,
            'service_slug' => Str::slug($request->service_title).'-'.uniqid(),
            'service_desc' => $request->service_desc,
            'service_icon' => $service_icon,
            'file_path' => $filePath,
            'service_content' => $request->service_content,
        ]);

        return redirect('/admin/services')->with('success', 'Service updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $service = Service::findOrFail($id);

        // Delete the associated file if it exists
        if ($service->file_path && Storage::disk('public')->exists($service->file_path)) {
            Storage::disk('public')->delete($service->file_path);
        }

        if ($service->service_icon && Storage::disk('public')->exists($service->service_icon)) {
            Storage::disk('public')->delete($service->service_icon);
        }

        $service->delete();

        return redirect()->route('admin.services.index')->with('success', 'Service deleted successfully.');
    }
}
