<?php

namespace App\cms\shift\Controllers;

use App\cms\shift\Models\Shift;
use App\cms\shift\Requests\ShiftRequest;
use App\Http\Controllers\Controller;

class ShiftController extends Controller
{
    public function index() { return view('cms.shift.index', ['shifts' => Shift::latest()->paginate(10)]); }
    public function create() { return view('cms.shift.form', ['shift' => new Shift()]); }
    public function store(ShiftRequest $request) { Shift::create($request->validated()); return redirect()->route('shifts.index')->with('success','Shift created.'); }
    public function edit(Shift $shift) { return view('cms.shift.form', compact('shift')); }
    public function update(ShiftRequest $request, Shift $shift) { $shift->update($request->validated()); return redirect()->route('shifts.index')->with('success','Shift updated.'); }
    public function destroy(Shift $shift) { $shift->delete(); return back()->with('success','Shift removed.'); }
}