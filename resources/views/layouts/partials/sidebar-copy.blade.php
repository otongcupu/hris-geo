<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="{{ route('dashboard') }}" class="brand-link text-decoration-none">
        <span class="brand-text fw-bold ms-2">HRIS</span>
    </a>

    <div class="sidebar">
        <nav class="mt-3">
            <ul class="nav nav-pills nav-sidebar flex-column" data-lte-toggle="treeview" role="menu">

                {{-- NAV-HEADER: Main --}}
                <li class="nav-header">MAIN</li>
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-home"></i>
                        <p>Dashboard</p>
                    </a>
                </li>

                {{-- NAV-HEADER: Master Data (tanpa nav-tree, hanya nav-item) --}}
                <li class="nav-header">MASTER DATA</li>
                @role('admin')
                    <li class="nav-item">
                        <a href="{{ route('divisions.index') }}" class="nav-link {{ request()->is('divisions*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-sitemap"></i>
                            <p>Divisions</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('cities.index') }}" class="nav-link {{ request()->is('cities*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-city"></i>
                            <p>Cities</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('locations.index') }}" class="nav-link {{ request()->is('locations*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-location-dot"></i>
                            <p>Locations</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('employees.index') }}" class="nav-link {{ request()->is('employees*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-users"></i>
                            <p>Employees</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('trip-rates.index') }}" class="nav-link {{ request()->is('trip-rates*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-coins"></i>
                            <p>Trip Rates</p>
                        </a>
                    </li>
                @endrole

                {{-- NAV-HEADER: Transactions --}}
                <li class="nav-header">TRANSACTIONS</li>
                @role('employee|hr|admin')
                    <li class="nav-item">
                        <a href="{{ route('presence.today') }}" class="nav-link {{ request()->is('presence*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-fingerprint"></i>
                            <p>Presence</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('presences.index') }}" class="nav-link {{ request()->is('presences*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-clock-rotate-left"></i>
                            <p>Presence History</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('leaves.index') }}" class="nav-link {{ request()->is('leaves*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-briefcase"></i>
                            <p>Leaves</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('adjustments.index') }}" class="nav-link {{ request()->is('adjustments*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-user-gear"></i>
                            <p>Attendance Adjustments</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('trips.index') }}" class="nav-link {{ request()->is('trips*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-suitcase-rolling"></i>
                            <p>Business Trips</p>
                        </a>
                    </li>
                @endrole

                {{-- NAV-HEADER: Reports --}}
                <li class="nav-header">REPORTS</li>
                @role('hr|admin')
                    <li class="nav-item">
                        <a href="{{ route('reports.attendance.monthly') }}" class="nav-link {{ request()->is('reports/attendance') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-file-lines"></i>
                            <p>Report Attendance</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('reports.payroll.summary') }}" class="nav-link {{ request()->is('reports/payroll*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-sack-dollar"></i>
                            <p>Report Payroll</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('payroll.periods') }}" class="nav-link {{ request()->is('payroll*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-file-invoice-dollar"></i>
                            <p>Payroll</p>
                        </a>
                    </li>
                @endrole

            </ul>
        </nav>
    </div>
</aside>
