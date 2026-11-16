<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Rules\SafeLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.employees.index', [
            'employee' => Employee::all(), // Replace with actual employee data retrieval
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.employees.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        request()->validate([
            'employee_name' => 'required',
            'employee_designation' => 'required',
            'employee_twitter' => ['nullable', 'max:2048', new SafeLink],
            'employee_facebook' => ['nullable', 'max:2048', new SafeLink],
            'employee_instagram' => ['nullable', 'max:2048', new SafeLink],
            'employee_linkedln' => ['nullable', 'max:2048', new SafeLink],
            'file_path' => 'required|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048',
            'sort_order' => 'nullable',
        ]);

        // Assuming the model is named Employee
        Employee::create([
            'employee_name' => request('employee_name'),
            'employee_designation' => request('employee_designation'),
            'employee_twitter' => request('employee_twitter'),
            'employee_facebook' => request('employee_facebook'),
            'employee_instagram' => request('employee_instagram'),
            'employee_linkedln' => request('employee_linkedln'),
            'file_path' => request('file_path')->store('employee_images', 'public'),
            'sort_order' => request('sort_order'),
        ]);

        return redirect('/admin/employees')->with('success', 'Employee created successfully!');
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
        return view('admin.employees.edit', [
            'employee' => Employee::findOrFail($id),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Employee $employee)
    {
        request()->validate([
            'employee_name' => 'required',
            'employee_designation' => 'required',
            'employee_twitter' => ['nullable', 'max:2048', new SafeLink],
            'employee_facebook' => ['nullable', 'max:2048', new SafeLink],
            'employee_instagram' => ['nullable', 'max:2048', new SafeLink],
            'employee_linkedln' => ['nullable', 'max:2048', new SafeLink],
            'file_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048',
            'sort_order' => 'nullable',
        ]);

        // Check if a new file is uploaded
        if (request()->hasFile('file_path')) {
            // Delete old image if it exists
            if ($employee->file_path && Storage::disk('public')->exists($employee->file_path)) {
                Storage::disk('public')->delete($employee->file_path);
            }

            // Store the new image
            $filePath = request('file_path')->store('employee_images', 'public');
        } else {
            $filePath = $employee->file_path; // Keep existing file if no new file is uploaded
        }

        $employee->update([
            'employee_name' => request('employee_name'),
            'employee_designation' => request('employee_designation'),
            'employee_twitter' => request('employee_twitter'),
            'employee_facebook' => request('employee_facebook'),
            'employee_instagram' => request('employee_instagram'),
            'employee_linkedln' => request('employee_linkedln'),
            'file_path' => $filePath,
            'sort_order' => request('sort_order'),
        ]);

        return redirect('/admin/employees')->with('success', 'Updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $employee = Employee::findOrFail($id);

        // Delete the associated file if it exists
        if ($employee->file_path && Storage::disk('public')->exists($employee->file_path)) {
            Storage::disk('public')->delete($employee->file_path);
        }

        $employee->delete();

        return redirect('/admin/employees')->with('success', 'Employee deleted successfully.');
    }
}
