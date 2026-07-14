<aside class="sidebar text-white p-3">
    <div class="d-flex align-items-center gap-2 mb-4">
        <div class="brand-mark">{{ strtoupper(substr($companySettings->company_name ?? 'A', 0, 1)) }}</div>
        <strong>{{ $companySettings->company_name ?? 'Attendance CMS' }}</strong>
    </div>
    <nav class="nav flex-column gap-1">
        @can('reports.view')<a class="nav-link {{ request()->routeIs('dashboard*') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bx bx-grid-alt"></i> Dashboard</a>@endcan
        @can('employees.view')<a class="nav-link {{ request()->routeIs('employees*') ? 'active' : '' }}" href="{{ route('employees.index') }}"><i class="bx bx-id-card"></i> Employees</a>@endcan
        @canany(['departments.manage','employees.view'])<a class="nav-link {{ request()->routeIs('departments*') ? 'active' : '' }}" href="{{ route('departments.index') }}"><i class="bx bx-building"></i> Departments</a>@endcanany
        @canany(['designations.manage','employees.view'])<a class="nav-link {{ request()->routeIs('designations*') ? 'active' : '' }}" href="{{ route('designations.index') }}"><i class="bx bx-briefcase"></i> Designations</a>@endcanany
        @can('attendance.mark')<a class="nav-link {{ request()->routeIs('attendance.index') ? 'active' : '' }}" href="{{ route('attendance.index') }}"><i class="bx bx-calendar-check"></i> Attendance</a>@endcan
        @can('reports.view')<a class="nav-link {{ request()->routeIs('attendance.history') || request()->routeIs('attendance.monthly') ? 'active' : '' }}" href="{{ route('attendance.history') }}"><i class="bx bx-history"></i> Attendance History</a>@endcan
        @can('leave.request')<a class="nav-link {{ request()->routeIs('leave.*') && ! request()->routeIs('leave-types*') ? 'active' : '' }}" href="{{ route('leave.index') }}"><i class="bx bx-calendar-minus"></i> Leave</a>@endcan
        @can('permission.request')<a class="nav-link {{ request()->routeIs('permission-requests*') ? 'active' : '' }}" href="{{ route('permission-requests.index') }}"><i class="bx bx-time-five"></i> Permissions</a>@endcan
        @can('shifts.manage')<a class="nav-link {{ request()->routeIs('shifts*') ? 'active' : '' }}" href="{{ route('shifts.index') }}"><i class="bx bx-slider"></i> Shifts</a>@endcan
        @can('leave.manage')<a class="nav-link {{ request()->routeIs('leave-types*') ? 'active' : '' }}" href="{{ route('leave-types.index') }}"><i class="bx bx-list-ul"></i> Leave Types</a>@endcan
        @can('roles.manage')<a class="nav-link {{ request()->routeIs('roles*') ? 'active' : '' }}" href="{{ route('roles.index') }}"><i class="bx bx-lock-alt"></i> Roles</a>@endcan
        @if(auth()->user()?->can('settings.manage') || auth()->user()?->hasAnyRole(['Super Admin','HR Manager']))
            <a class="nav-link {{ request()->routeIs('configuration*') ? 'active' : '' }}" href="{{ route('configuration.edit') }}"><i class="bx bx-cog"></i> Configuration</a>
        @endif
    </nav>
</aside>
