@extends('layouts.adminlte')
@section('title', 'Presence History')
@section('page-title', 'Presence History')

@section('content')
    @if (session('ok'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('ok') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <form method="get" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label">Dari</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Sampai</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control">
                </div>

                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($statuses as $s)
                            <option value="{{ $s->code }}" @selected($status === $s->code)>{{ $s->code }} — {{ $s->label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($isAdminOrHr)
                    <div class="col-md-3">
                        <label class="form-label">Karyawan</label>
                        <select name="employee_id" class="form-select">
                            <option value="">Semua</option>
                            @foreach ($employees as $e)
                                <option value="{{ $e->id }}" @selected($empId == $e->id)>{{ $e->full_name }} — {{ $e->nik }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Lokasi</label>
                        <select name="location_id" class="form-select">
                            <option value="">Semua</option>
                            @foreach ($locations as $l)
                                <option value="{{ $l->id }}" @selected($locId == $l->id)>{{ $l->code }} — {{ $l->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="form-label">Cari Nama/NIK</label>
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Ketik nama atau NIK">
                    </div>
                @endif

                <div class="col-12 col-md-2 d-grid">
                    <button class="btn btn-outline-primary"><i class="fas fa-filter me-1"></i> Filter</button>
                </div>
                <div class="col-12 col-md-2 d-grid">
                    <a href="{{ route('presences.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:60px">#</th>
                            <th>Tanggal</th>
                            @if ($isAdminOrHr)
                                <th>Karyawan</th>
                            @endif
                            <th>CI</th>
                            <th>CO</th>
                            <th>Status</th>
                            <th>Lokasi In</th>
                            <th>Lokasi Out</th>
                            <th style="width:90px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $badge = fn($pc) => match ($pc?->badge_color) {
                                'red' => 'bg-danger',
                                'green' => 'bg-success',
                                'yellow' => 'bg-warning text-dark',
                                'white' => 'bg-light text-dark',
                                default => 'bg-secondary',
                            };
                        @endphp
                        @forelse($presences as $i => $p)
                            <tr>
                                <td>{{ $presences->firstItem() + $i }}</td>
                                <td>{{ $p->date?->format('d M Y') }}</td>
                                @if ($isAdminOrHr)
                                    <td>{{ $p->employee?->full_name }} <div class="text-muted small">{{ $p->employee?->nik }}</div>
                                    </td>
                                @endif
                                <td>{{ $p->check_in_at?->format('H:i:s') ?? '—' }}</td>
                                <td>{{ $p->check_out_at?->format('H:i:s') ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $badge($p->status) }}">{{ $p->status?->code ?? '—' }}</span>
                                    <span class="text-muted small">{{ $p->status?->label }}</span>
                                </td>
                                <td>{{ $p->inLocation?->code ?? '—' }}</td>
                                <td>{{ $p->outLocation?->code ?? '—' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('presences.show', $p) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isAdminOrHr ? 9 : 8 }}" class="text-center py-4">Tidak ada data.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            {{ $presences->links() }}
        </div>
    </div>
@endsection
