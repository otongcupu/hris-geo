@extends('layouts.adminlte')
@section('title', 'Attendance Monthly')
@section('page-title', 'Attendance Monthly Report')

@section('content')
    @php
        $mval = $filters['month'] ?? $start->format('Y-m');
    @endphp

    <div class="card mb-3">
        <div class="card-body">
            <form class="row g-2 align-items-end" method="get" action="{{ route('reports.attendance.monthly') }}">
                <div class="col-md-3">
                    <label class="form-label">Bulan</label>
                    <input type="month" name="month" value="{{ $mval }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Divisi</label>
                    <select name="division_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Division::orderBy('name')->get() as $d)
                            <option value="{{ $d->id }}" @selected(($filters['divisionId'] ?? null) == $d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Lokasi</label>
                    <select name="location_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Location::orderBy('name')->get() as $l)
                            <option value="{{ $l->id }}" @selected(($filters['locationId'] ?? null) == $l->id)>{{ $l->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Karyawan</label>
                    <select name="employee_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($employees as $e)
                            <option value="{{ $e->id }}" @selected(($filters['employeeId'] ?? null) == $e->id)>{{ $e->full_name }} — {{ $e->nik }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-grid">
                    <button class="btn btn-outline-primary"><i class="fas fa-filter me-1"></i> Tampilkan</button>
                </div>
                <div class="col-md-3 d-grid">
                    <a class="btn btn-primary" href="{{ route('reports.attendance.monthly.csv', request()->all()) }}"><i class="fas fa-download me-1"></i> Export CSV</a>
                </div>
                <div class="col-md-6 text-end">
                    <div class="text-muted">Periode: {{ $start->format('d M Y') }} – {{ $end->format('d M Y') }}</div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>NIK</th>
                        <th>Nama</th>
                        <th>Divisi</th>
                        <th>Lokasi</th>
                        <th>IN</th>
                        <th>DT</th>
                        <th>IDT</th>
                        <th>PA</th>
                        <th>IPA</th>
                        <th>TCK</th>
                        <th>TCM</th>
                        <th>CT</th>
                        <th>CTD</th>
                        <th>CK</th>
                        <th>SD</th>
                        <th>DLK</th>
                        <th>MK</th>
                        <th>HB</th>
                        <th>OF</th>
                        <th class="text-primary">Terlambat</th>
                        <th class="text-danger">Absen</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                        <tr>
                            <td>{{ $r->nik }}</td>
                            <td>{{ $r->name }}</td>
                            <td>{{ $r->division }}</td>
                            <td>{{ $r->location }}</td>

                            <td>{{ $r->IN }}</td>
                            <td>{{ $r->DT }}</td>
                            <td>{{ $r->IDT }}</td>
                            <td>{{ $r->PA }}</td>
                            <td>{{ $r->IPA }}</td>

                            <td>{{ $r->TCK }}</td>
                            <td>{{ $r->TCM }}</td>
                            <td>{{ $r->CT }}</td>
                            <td>{{ $r->CTD }}</td>
                            <td>{{ $r->CK }}</td>
                            <td>{{ $r->SD }}</td>
                            <td>{{ $r->DLK }}</td>
                            <td>{{ $r->MK }}</td>
                            <td>{{ $r->HB }}</td>
                            <td>{{ $r->OF }}</td>

                            <td class="text-primary fw-bold">{{ $r->late_total }}</td>
                            <td class="text-danger fw-bold">{{ $r->absent_total }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="21" class="text-center py-4">Tidak ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
