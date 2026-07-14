<?php

namespace App\cms\Exports;

use App\cms\attendance\Models\Attendance;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DailyAttendanceExport implements FromCollection, WithHeadings
{
    public function __construct(private string $date) {}
    public function collection() { return Attendance::with('employee.user','employee.department')->whereDate('date', $this->date)->get()->map(fn ($a) => [$a->date->format('Y-m-d'), $a->employee->employee_code, $a->employee->user->name, optional($a->employee->department)->name, $a->check_in, $a->check_out, $a->status, $a->late_minutes, $a->early_leave_minutes, $a->remarks]); }
    public function headings(): array { return ['Date','Code','Employee','Department','Check In','Check Out','Status','Late Minutes','Early Leave Minutes','Remarks']; }
}