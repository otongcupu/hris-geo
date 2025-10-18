@extends('layouts.adminlte')
@section('title', 'Leave Requests')
@section('page-title', 'Leave Requests')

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
                    <label class="form-label">Tipe</label>
                    <select name="type" class="form-select">
                        <option value="">Semua</option>
                        <option value="CT" @selected($type === 'CT')>CT — Cuti Tahunan</option>
                        <option value="CK" @selected($type === 'CK')>CK — Cuti Khusus</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="pending" @selected($status === 'pending')>Pending</option>
                        <option value="approved" @selected($status === 'approved')>Approved</option>
                        <option value="rejected" @selected($status === 'rejected')>Rejected</option>
                    </select>
                </div>
                @if ($isAdminOrHr)
                    <div class="col-md-4">
                        <label class="form-label">Karyawan</label>
                        <select name="employee_id" class="form-select">
                            <option value="">Semua</option>
                            @foreach ($employees as $e)
                                <option value="{{ $e->id }}" @selected($empId == $e->id)>{{ $e->full_name }} — {{ $e->nik }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Cari Nama/NIK</label>
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Ketik nama/NIK">
                    </div>
                @endif
                <div class="col-md-2 d-grid">
                    <button class="btn btn-outline-primary"><i class="fas fa-filter me-1"></i> Filter</button>
                </div>
                <div class="col-md-2 d-grid">
                    <a href="{{ route('leaves.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
                <div class="col-md-3 d-grid ms-auto">
                    <a href="{{ route('leaves.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i> Ajukan Cuti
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
                            <th>Lama (hari kerja)</th>
                            <th>Status</th>
                            <th style="width:160px" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $i => $lr)
                            <tr>
                                <td>{{ $items->firstItem() + $i }}</td>
                                <td>{{ $lr->employee?->full_name }} <div class="text-muted small">{{ $lr->employee?->nik }}</div>
                                </td>
                                <td><span class="badge bg-light text-dark">{{ $lr->type }}</span></td>
                                <td>{{ $lr->start_date->format('d M Y') }} – {{ $lr->end_date->format('d M Y') }}</td>
                                <td>{{ $lr->days }}</td>
                                <td>
                                    @php $cls = ['pending'=>'bg-warning text-dark','approved'=>'bg-success','rejected'=>'bg-danger'][$lr->status]; @endphp
                                    <span class="badge {{ $cls }}">{{ ucfirst($lr->status) }}</span>
                                </td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('leaves.show', $lr) }}"><i class="fas fa-eye"></i></a>
                                    @if (
                                        $lr->status === 'pending' &&
                                            auth()->user()->hasAnyRole(['admin', 'hr']))
                                        <form action="{{ route('leaves.approve', $lr) }}" method="POST" class="d-inline">@csrf @method('PUT')
                                            <button class="btn btn-sm btn-success" onclick="return confirm('Setujui pengajuan ini?')"><i class="fas fa-check"></i></button>
                                        </form>
                                        <form action="{{ route('leaves.reject', $lr) }}" method="POST" class="d-inline">@csrf @method('PUT')
                                            <button class="btn btn-sm btn-danger" onclick="return confirm('Tolak pengajuan ini?')"><i class="fas fa-times"></i></button>
                                        </form>
                                    @endif
                                    @if ($lr->status === 'pending' && (auth()->user()->hasRole('employee') && auth()->user()->employee?->id === $lr->employee_id))
                                        <a class="btn btn-sm btn-warning" href="{{ route('leaves.edit', $lr) }}"><i class="fas fa-pen"></i></a>
                                        <form action="{{ route('leaves.destroy', $lr) }}" method="POST" class="d-inline">@csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Batalkan pengajuan ini?')"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">Belum ada data.</td>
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
