@extends('layouts.adminlte')

@section('title', 'Employee Detail')

@section('content')
    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="{{ $employee->photo_path ? asset('storage/' . $employee->photo_path) : 'https://via.placeholder.com/160' }}" class="img-thumbnail mb-3" style="width:160px;height:160px;object-fit:cover;">
                    <h5 class="mb-0">{{ $employee->full_name }}</h5>
                    <div class="text-muted">{{ $employee->nik }}</div>
                    <div class="mt-2"><span class="badge bg-info">{{ $employee->position ?: '—' }}</span></div>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item"><strong>Division:</strong> {{ $employee->division->name ?? '—' }}</li>
                    <li class="list-group-item"><strong>Work Group:</strong> {{ $employee->workGroup->name ?? '—' }}</li>
                    <li class="list-group-item"><strong>Work Shift:</strong> {{ $employee->workShift->name ?? '—' }}</li>
                    <li class="list-group-item"><strong>Hire Date:</strong> {{ $employee->hire_date?->toDateString() ?? '—' }}</li>
                    <li class="list-group-item"><strong>Resign Date:</strong> {{ $employee->fire_date?->toDateString() ?? '—' }}</li>
                    <li class="list-group-item"><strong>User:</strong> {{ $employee->user?->username ?? '—' }}
                        @if ($employee->user)
                            <span class="badge {{ $employee->user->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $employee->user->is_active ? 'Active' : 'Disabled' }}</span>
                        @endif
                    </li>
                </ul>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Lokasi Absen Diijinkan</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width:60px;">#</th>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th>Koordinat</th>
                                <th>Radius (m)</th>
                                <th>Default?</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $rows = collect([$employee->defaultLocation])
                                    ->merge($employee->allowedLocations)
                                    ->filter()
                                    ->unique('id')
                                    ->values();
                            @endphp
                            @forelse($rows as $i => $loc)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $loc->code }}</td>
                                    <td>{{ $loc->name }}</td>
                                    <td>{{ (float) $loc->lat }}, {{ (float) $loc->lng }}</td>
                                    <td>{{ (int) $loc->radius_meters }}</td>
                                    <td>
                                        @if ($employee->default_location_id === $loc->id)
                                            <span class="badge bg-primary">Default</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Belum ada lokasi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-2">
                <a href="{{ route('employees.edit', $employee) }}" class="btn btn-primary"><i class="fa fa-edit me-1"></i> Edit</a>
                <a href="{{ route('employees.index') }}" class="btn btn-secondary">Kembali</a>
            </div>
        </div>
    </div>
@endsection
