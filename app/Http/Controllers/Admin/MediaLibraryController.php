<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\MediaLibrary;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaLibraryController extends Controller
{
    

    /**
     * Display a listing of media files.
     */
    public function index()
    {
        $mediaFiles = MediaLibrary::orderBy('created_at', 'desc')->get();
        return view('admin.media_library.index', compact('mediaFiles'));
    }

    /**
     * Show the form for uploading a new media file.
     */
    public function create()
    {
        return view('admin.media_library.create');
    }

    /**
     * Store a newly uploaded media file in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'file' => 'required|file|max:10240', // max 10MB, adjust as needed
            'alt_text' => 'nullable|string|max:255',
        ]);

        $file = $request->file('file');

        // Generate unique file name
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

        // Store file in 'public/media' folder
        $path = $file->storeAs('public/media', $filename);

        // Save media info in DB
        $media = MediaLibrary::create([
            'file_name' => $file->getClientOriginalName(),
            'file_type' => $file->getClientOriginalExtension(),
            'url' => Storage::url($path),
            'uploaded_by' => auth()->id(),
            'size' => $file->getSize(),
            'alt_text' => $data['alt_text'] ?? null,
        ]);

        return redirect()->route('admin.media_library.index')
            ->with('success', 'Media uploaded successfully.');
    }

    /**
     * Display a specific media file.
     */
    public function show(MediaLibrary $mediaLibrary)
    {
        return view('admin.media_library.show', compact('mediaLibrary'));
    }

    /**
     * Show the form for editing the specified media file.
     */
    public function edit(MediaLibrary $mediaLibrary)
    {
        return view('admin.media_library.edit', compact('mediaLibrary'));
    }

    /**
     * Update the specified media file (only alt_text or replacement file).
     */
    public function update(Request $request, MediaLibrary $mediaLibrary)
    {
        $data = $request->validate([
            'file' => 'nullable|file|max:10240',
            'alt_text' => 'nullable|string|max:255',
        ]);

        // Replace file if a new one is uploaded
        if ($request->hasFile('file')) {
            // Delete old file
            if ($mediaLibrary->url && Storage::exists(str_replace('/storage/', 'public/', $mediaLibrary->url))) {
                Storage::delete(str_replace('/storage/', 'public/', $mediaLibrary->url));
            }

            $file = $request->file('file');
            $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('public/media', $filename);

            $mediaLibrary->update([
                'file_name' => $file->getClientOriginalName(),
                'file_type' => $file->getClientOriginalExtension(),
                'url' => Storage::url($path),
                'size' => $file->getSize(),
            ]);
        }

        // Update alt_text
        $mediaLibrary->update([
            'alt_text' => $data['alt_text'] ?? $mediaLibrary->alt_text,
        ]);

        return redirect()->route('admin.media_library.index')
            ->with('success', 'Media updated successfully.');
    }

    /**
     * Remove the specified media file from storage.
     */
    public function destroy(MediaLibrary $mediaLibrary)
    {
        // Delete the physical file
        if ($mediaLibrary->url && Storage::exists(str_replace('/storage/', 'public/', $mediaLibrary->url))) {
            Storage::delete(str_replace('/storage/', 'public/', $mediaLibrary->url));
        }

        $mediaLibrary->delete(); // soft delete if SoftDeletes trait is used

        return redirect()->route('admin.media_library.index')
            ->with('success', 'Media deleted successfully.');
    }
}
