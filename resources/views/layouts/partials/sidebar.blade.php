@php $u = auth()->user(); @endphp
<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark" data-overlayscrollbars="true">
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="brand-link">
            <span class="brand-text fw-bold">HRIS</span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2">
            {{-- penting: tanpa data-lte-toggle="treeview" karena kita tidak pakai nav-tree --}}
            <ul class="nav nav-pills nav-sidebar flex-column" role="menu">
                <li class="nav-header">MAIN</li>
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="nav-icon fa-solid fa-gauge fa-fw"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('profile.show') }}" class="nav-link {{ request()->routeIs('profile.show') ? 'active' : '' }}">
                        <i class="nav-icon fa-solid fa-user fa-fw"></i>
                        <span>My Profile</span>
                    </a>
                </li>

                @if ($u && in_array($u->role, ['admin', 'hr']))
                    <li class="nav-header">MASTER DATA</li>
                    <li class="nav-item">
                        <a href="{{ route('divisions.index') }}" class="nav-link {{ request()->is('divisions*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-sitemap fa-fw"></i>
                            <span>Divisions</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('cities.index') }}" class="nav-link {{ request()->is('cities*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-city fa-fw"></i>
                            <span>Cities</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('locations.index') }}" class="nav-link {{ request()->is('locations*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-location-dot fa-fw"></i>
                            <span>Locations</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('employees.index') }}" class="nav-link {{ request()->is('employees*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-users fa-fw"></i>
                            <span>Employees</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('payroll.entry.create') }}" class="nav-link {{ request()->is('payroll/entry') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-table-cells-large fa-fw"></i>
                            <span>Payroll Entry</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('trip-rates.index') }}" class="nav-link {{ request()->is('trip-rates*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-coins fa-fw"></i>
                            <span>Trip Rates</span>
                        </a>
                    </li>
                @endif

                @if ($u && in_array($u->role, ['employee', 'hr', 'admin']))
                    <li class="nav-header">TRANSACTIONS</li>
                    <li class="nav-item">
                        <a href="{{ route('presence.today') }}" class="nav-link {{ request()->is('presence*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-fingerprint fa-fw"></i>
                            <span>Presence</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('presences.index') }}" class="nav-link {{ request()->is('presences*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-clock-rotate-left fa-fw"></i>
                            <span>Presence History</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('leaves.index') }}" class="nav-link {{ request()->is('leaves*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-briefcase fa-fw"></i>
                            <span>Leaves</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('adjustments.index') }}" class="nav-link {{ request()->is('adjustments*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-user-gear fa-fw"></i>
                            <span>Attendance Adjustments</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('trips.index') }}" class="nav-link {{ request()->is('trips*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-suitcase-rolling fa-fw"></i>
                            <span>Business Trips</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('overtimes.index') }}" class="nav-link {{ request()->is('overtimes*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-stopwatch fa-fw"></i>
                            <span>Overtime</span>
                        </a>
                    </li>
                @endif

                @if ($u && in_array($u->role, ['hr', 'admin']))
                    <li class="nav-header">REPORTS</li>
                    <li class="nav-item">
                        <a href="{{ route('reports.attendance.monthly') }}" class="nav-link {{ request()->is('reports/attendance-monthly*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-file-lines fa-fw"></i>
                            <span>Report Attendance</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('reports.payroll.summary') }}" class="nav-link {{ request()->is('reports/payroll*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-sack-dollar fa-fw"></i>
                            <span>Report Payroll</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('payroll.periods') }}" class="nav-link {{ request()->is('payroll*') ? 'active' : '' }}">
                            <i class="nav-icon fa-solid fa-file-invoice-dollar fa-fw"></i>
                            <span>Payroll</span>
                        </a>
                    </li>
                @endif
                <li class="nav-item mt-2">
                    <a href="#" class="nav-link text-danger" onclick="event.preventDefault();document.getElementById('logout-form-side').submit();">
                        <i class="nav-icon fa-solid fa-right-from-bracket fa-fw"></i>
                        <span>Logout</span>
                    </a>
                    <form id="logout-form-side" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
                </li>
                {{-- <li class="nav-item">
                    <form method="POST" action="{{ route('logout') }}" class="px-3 py-2">
                        @csrf
                        <button class="btn btn-outline-secondary w-100">Logout</button>
                    </form>
                </li> --}}
            </ul>
        </nav>
    </div>
</aside>
