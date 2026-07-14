<?php

namespace App\cms\Exports;

use App\cms\permission_request\Models\PermissionRequest;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PermissionRequestsExport implements FromCollection, WithHeadings
{
    public function __construct(private array $filters = []) {}
    public function collection() { return PermissionRequest::with('employee.user')->when($this->filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->get()->map(fn ($r) => [$r->employee->user->name, $r->date->format('Y-m-d'), $r->from_time, $r->to_time, $r->status, $r->reason, $r->rejection_reason]); }
    public function headings(): array { return ['Employee','Date','From','To','Status','Reason','Rejection Reason']; }
}
