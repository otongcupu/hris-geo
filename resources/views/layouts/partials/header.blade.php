<header class="app-header">
    <nav class="navbar navbar-expand bg-body shadow-sm">
        <div class="container-fluid">
            {{-- Sidebar toggler --}}
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Toggle sidebar">
                        <i class="fa-solid fa-bars"></i>
                    </a>
                </li>
            </ul>

            {{-- Right menu --}}
            <ul class="navbar-nav ms-auto">
                @php $u = auth()->user(); @endphp
                @if ($u)
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" data-bs-auto-close="outside" href="#" aria-expanded="false">
                            <i class="fa-regular fa-user me-1"></i>
                            <span class="d-none d-md-inline">
                                {{ $u->employee?->full_name ?? 'Administrator' }}
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            {{-- tambahkan menu profile/settings kalau perlu --}}
                            <li>
                                <form method="POST" action="{{ route('logout') }}" class="px-3 py-2">
                                    @csrf
                                    <button class="btn btn-outline-secondary w-100">Logout</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @endif
            </ul>
        </div>
    </nav>
</header>
