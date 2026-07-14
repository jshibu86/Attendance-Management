<?php

namespace App\cms\Exports;

use App\cms\leave\Models\LeaveRequest;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LeaveRequestsExport implements FromCollection, WithHeadings
{
    public function __construct(private array $filters = []) {}
    public function collection() { return LeaveRequest::with('employee.user','leaveType')->when($this->filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->get()->map(fn ($r) => [$r->employee->user->name, $r->leaveType->name, $r->from_date->format('Y-m-d'), $r->to_date->format('Y-m-d'), $r->total_days, $r->status, $r->reason, $r->rejection_reason]); }
    public function headings(): array { return ['Employee','Leave Type','From','To','Days','Status','Reason','Rejection Reason']; }
}
