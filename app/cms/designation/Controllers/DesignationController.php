<?php

namespace App\cms\designation\Controllers;

use App\cms\designation\Requests\DesignationRequest;
use App\cms\employee\Models\Department;
use App\cms\employee\Models\Designation;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DesignationController extends Controller
{
    public function index(Request $request)
    {
        $designations = Designation::with('department')
            ->withCount('employees')
            ->when($request->search, fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))
            ->when($request->department_id, fn ($query, $departmentId) => $query->where('department_id', $departmentId))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('cms.designation.index', [
            'designations' => $designations,
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        abort_unless(auth()->user()->can('designations.manage'), 403);

        return view('cms.designation.form', ['designation' => new Designation(), 'departments' => Department::orderBy('name')->get()]);
    }

    public function store(DesignationRequest $request)
    {
        Designation::create($request->validated());

        return redirect()->route('designations.index')->with('success', 'Designation created.');
    }

    public function edit(Designation $designation)
    {
        abort_unless(auth()->user()->can('designations.manage'), 403);

        return view('cms.designation.form', ['designation' => $designation, 'departments' => Department::orderBy('name')->get()]);
    }

    public function update(DesignationRequest $request, Designation $designation)
    {
        $designation->update($request->validated());

        return redirect()->route('designations.index')->with('success', 'Designation updated.');
    }

    public function destroy(Designation $designation)
    {
        abort_unless(auth()->user()->can('designations.manage'), 403);

        if ($designation->employees()->exists()) {
            return back()->withErrors(['designation' => 'Move employees before deleting this designation.']);
        }

        $designation->delete();

        return back()->with('success', 'Designation deleted.');
    }
}
