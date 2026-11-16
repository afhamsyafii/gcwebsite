<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Career;
use Illuminate\Support\Str;

class CareerController extends Controller
{
    /**
     * Display a listing of the careers.
     */
    public function index()
    {
        return view('admin.careers.index', [
            'career' => Career::all()
        ]);
    }

    /**
     * Show the form for creating a new career.
     */
    public function create()
    {
        return view('admin.careers.create');
    }

    /**
     * Store a newly created career.
     */
    public function store(Request $request)
    {
        $request->validate([
            'career_title'      => 'required|string|max:255',
            'career_description'=> 'nullable|string',
            'work_type'         => 'nullable|string|max:100',
            'employment_type'   => 'nullable|string|max:100',
            'status'            => 'required|in:' . Career::STATUS_OPEN . ',' . Career::STATUS_CLOSED,
        ]);

        Career::create([
            'uuid'              => Str::uuid(),
            'career_title'      => $request->career_title,
            'slug'              => Str::slug($request->career_title) . '-' . uniqid(),
            'career_description'=> $request->career_description,
            'work_type'         => $request->work_type,
            'employment_type'   => $request->employment_type,
            'status'            => $request->status,
        ]);

        return redirect('/admin/careers')->with('success', 'Career created successfully!');
    }

    /**
     * Show the form for editing the career.
     */
    public function edit(Career $career)
    {
        return view('admin.careers.edit', compact('career'));
    }

    /**
     * Update the specified career.
     */
    public function update(Request $request, Career $career)
    {
        $request->validate([
            'career_title'      => 'required|string|max:255',
            'career_description'=> 'nullable|string',
            'work_type'         => 'nullable|string|max:100',
            'employment_type'   => 'nullable|string|max:100',
            'status'            => 'required|in:' . Career::STATUS_OPEN . ',' . Career::STATUS_CLOSED,
        ]);

        // Update slug only if title changes
        $slug = $career->career_title !== $request->career_title
            ? Str::slug($request->career_title) . '-' . uniqid()
            : $career->slug;

        $career->update([
            'career_title'      => $request->career_title,
            'slug'              => $slug,
            'career_description'=> $request->career_description,
            'work_type'         => $request->work_type,
            'employment_type'   => $request->employment_type,
            'status'            => $request->status,
        ]);

        return redirect('/admin/careers')->with('success', 'Career updated successfully!');
    }

    /**
     * Remove the specified career.
     */
    public function destroy(Career $career)
    {
        $career->delete();

        return redirect('/admin/careers')->with('success', 'Career deleted successfully!');
    }
}
