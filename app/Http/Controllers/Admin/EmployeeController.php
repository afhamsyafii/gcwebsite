<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Rules\SafeLink;
use App\Security\Rbac;
use App\Services\Website\Administration;
use App\Services\Website\ProcessingFailure;
use App\Services\Website\PublicImageUploads;
use App\Support\SafeUrls;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function index()
    {
        return view('admin.employees.index', ['employee' => Employee::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.employees.create');
    }

    public function store(Request $request, PublicImageUploads $uploads)
    {
        return $this->save($request, $uploads);
    }

    public function show(string $id)
    {
        abort(404);
    }

    public function edit(Employee $employee)
    {
        return view('admin.employees.edit', compact('employee'));
    }

    public function update(Request $request, Employee $employee, PublicImageUploads $uploads)
    {
        return $this->save($request, $uploads, $employee);
    }

    private function save(Request $request, PublicImageUploads $uploads, ?Employee $existing = null)
    {
        $rules = [
            'employee_name' => 'required|string|max:255',
            'employee_designation' => 'required|string|max:255',
            'bio' => 'nullable|string|max:1500',
            'sort_order' => 'nullable|integer|min:0|max:10000',
            'file_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048',
        ];
        foreach (['employee_twitter', 'employee_facebook', 'employee_instagram', 'employee_linkedln'] as $field) {
            $rules[$field] = ['bail', 'nullable', 'string', 'max:2048', new SafeLink];
        }
        foreach (['is_public', 'is_leadership', 'publish_linkedin'] as $field) {
            $rules[$field] = 'nullable|boolean';
        }
        if ($existing) {
            $rules['_version'] = 'required|string|size:64';
        }
        $data = $request->validate($rules);
        $prepared = [];

        try {
            $prepared = $uploads->prepare(array_filter(['file_path' => $request->file('file_path')]), ['file_path' => 'employee_images']);
            Rbac::mutate(function () use ($request, $existing, $data, $prepared) {
                $actor = Administration::actor($request->user(), (string) $request->session()->get('auth_version'), $existing ? 'employees.update' : 'employees.create');
                $employee = $existing ? Employee::lockForUpdate()->findOrFail($existing->id) : new Employee(['file_path' => '', 'sort_order' => 0]);
                if ($existing) {
                    abort_unless(hash_equals(Administration::version($employee), $data['_version']), 409, 'Employee changed. Reload before saving.');
                }

                $changes = Arr::except($data, ['_version', 'file_path']);
                foreach (['employee_twitter', 'employee_facebook', 'employee_instagram', 'employee_linkedln'] as $field) {
                    $legacy = $employee->getRawOriginal($field);
                    if (array_key_exists($field, $changes) && $changes[$field] === null && $legacy && ! SafeUrls::link($legacy)) {
                        unset($changes[$field]);
                    }
                }
                $employee->fill($prepared + $changes);
                $employee->sort_order ??= 0;
                if ($employee->publish_linkedin && ! SafeUrls::linkedInProfile($employee->employee_linkedln)) {
                    throw ValidationException::withMessages(['employee_linkedln' => 'Enter a valid HTTPS LinkedIn profile before enabling the public link.']);
                }
                $employee->save();
                Rbac::audit($existing ? 'employee.updated' : 'employee.created', 'employee:'.$employee->id, [
                    'is_public' => (bool) $employee->is_public,
                    'portrait_replaced' => isset($prepared['file_path']),
                ], $actor->id);
            });
        } catch (\Throwable $error) {
            $uploads->discard($prepared);
            if ($error instanceof QueryException || $error instanceof ProcessingFailure) {
                return response()->json(['message' => 'The employee could not be saved. The previous portrait was retained.'], 503);
            }
            throw $error;
        }

        return redirect()->route('employees.index')->with('success', 'Employee saved.');
    }

    public function destroy(Request $request, Employee $employee)
    {
        $data = $request->validate(['_version' => 'required|string|size:64']);
        Rbac::mutate(function () use ($request, $employee, $data) {
            $actor = Administration::actor($request->user(), (string) $request->session()->get('auth_version'), 'employees.delete');
            $current = Employee::lockForUpdate()->findOrFail($employee->id);
            abort_unless(hash_equals(Administration::version($current), $data['_version']), 409, 'Employee changed. Reload before deleting.');
            $current->delete();
            Rbac::audit('employee.deleted', 'employee:'.$employee->id, [], $actor->id);
        });

        return redirect()->route('employees.index')->with('success', 'Employee removed. Previously public portrait files were retained.');
    }
}
