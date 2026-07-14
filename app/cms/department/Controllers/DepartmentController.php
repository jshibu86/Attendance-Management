<?php

namespace App\cms\department\Controllers;

use App\cms\department\Requests\DepartmentRequest;
use App\cms\employee\Models\Department;
use App\cms\shift\Models\Shift;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $departments = Department::withCount(['employees', 'designations'])
            ->with('shift')
            ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('cms.department.index', compact('departments'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('departments.manage'), 403);

        return view('cms.department.form', ['department' => new Department(), 'shifts' => Shift::orderBy('name')->get()]);
    }

    public function store(DepartmentRequest $request)
    {
        Department::create($request->validated());

        return redirect()->route('departments.index')->with('success', 'Department created.');
    }

    public function edit(Department $department)
    {
        abort_unless(auth()->user()->can('departments.manage'), 403);

        return view('cms.department.form', ['department' => $department, 'shifts' => Shift::orderBy('name')->get()]);
    }

    public function update(DepartmentRequest $request, Department $department)
    {
        $department->update($request->validated());

        return redirect()->route('departments.index')->with('success', 'Department updated.');
    }

    public function destroy(Department $department)
    {
        abort_unless(auth()->user()->can('departments.manage'), 403);

        if ($department->employees()->exists()) {
            return back()->withErrors(['department' => 'Move or deactivate employees before deleting this department.']);
        }

        $department->delete();

        return back()->with('success', 'Department deleted.');
    }
}
