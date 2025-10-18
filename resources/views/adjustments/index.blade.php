@extends('layouts.adminlte')
@section('title', 'Attendance Adjustments')
@section('page-title', 'Attendance Adjustments')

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
                <div class="col-md-3">
                    <label class="form-label">Cari Nama/NIK</label>
                    <input type="text" name="q" value="{{ $q }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Dari</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Sampai</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control">
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn btn-outline-primary"><i class="fas fa-filter me-1"></i> Filter</button>
                </div>
                <div class="col-md-3 d-grid">
                    <a href="{{ route('adjustments.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i> Buat Adjustment
                    </a>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:60px">#</th>
                            <th>Karyawan</th>
                            <th>Tipe</th>
                            <th>Rentang</th>
                            <th>Alasan</th>
                            <th>Dibuat oleh</th>
                            <th>Dibuat pada</th>
                            <th style="width:90px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $i => $a)
                            <tr>
                                <td>{{ $items->firstItem() + $i }}</td>
                                <td>{{ $a->employee?->full_name }} <div class="text-muted small">{{ $a->employee?->nik }}</div>
                                </td>
                                <td><span class="badge bg-light text-dark">{{ $a->type }}</span></td>
                                <td>{{ $a->start_date->format('d M Y') }} – {{ $a->end_date->format('d M Y') }}</td>
                                <td>{{ $a->reason ?? '—' }}</td>
                                <td>{{ $a->creator?->name }}</td>
                                <td>{{ $a->created_at?->format('d M Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('adjustments.show', $a) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a>
                                    <form action="{{ route('adjustments.destroy', $a) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus adjustment ini? (Presensi tidak diubah balik)')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4">Belum ada data.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            {{ $items->links() }}
        </div>
    </div>
@endsection
