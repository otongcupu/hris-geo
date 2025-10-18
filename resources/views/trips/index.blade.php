@extends('layouts.adminlte')
@section('title', 'Business Trips')
@section('page-title', 'Business Trips')

@section('content')
    @if (session('ok'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('ok') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @php $isHrAdm = auth()->user() && in_array(auth()->user()->role,['admin','hr']); @endphp

    <div class="card">
        <div class="card-header">
            <form method="get" class="row g-2 align-items-end">
                @if ($isHrAdm)
                    <div class="col-md-4">
                        <label class="form-label">Karyawan</label>
                        <select name="employee_id" class="form-select">
                            <option value="">Semua</option>
                            @foreach ($employees as $e)
                                <option value="{{ $e->id }}" @selected($empId == $e->id)>{{ $e->full_name }} — {{ $e->nik }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                        <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                        <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
                    </select>
                </div>
                @if ($isHrAdm)
                    <div class="col-md-4">
                        <label class="form-label">Cari Nama/NIK</label>
                        <input type="text" name="q" value="{{ $q }}" class="form-control">
                    </div>
                @endif
                <div class="col-md-2 d-grid">
                    <button class="btn btn-outline-primary"><i class="fas fa-filter me-1"></i> Filter</button>
                </div>
                <div class="col-md-3 d-grid ms-auto">
                    <a href="{{ route('trips.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Ajukan Trip</a>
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
                            <th>Rentang</th>
                            <th>Tujuan</th>
                            <th>Tarif</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th style="width:160px" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $i => $t)
                            <tr>
                                <td>{{ $items->firstItem() + $i }}</td>
                                <td>{{ $t->employee?->full_name }} <div class="text-muted small">{{ $t->employee?->nik }}</div>
                                </td>
                                <td>{{ $t->start_date->format('d M Y') }} – {{ $t->end_date->format('d M Y') }}</td>
                                <td>{{ $t->destination }}</td>
                                <td>{{ $t->rate?->name }}</td>
                                <td>Rp {{ number_format($t->amount_total, 0, ',', '.') }}</td>
                                <td>
                                    @php $cls = ['pending'=>'bg-warning text-dark','approved'=>'bg-success','rejected'=>'bg-danger'][$t->status]; @endphp
                                    <span class="badge {{ $cls }}">{{ ucfirst($t->status) }}</span>
                                </td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('trips.show', $t) }}"><i class="fas fa-eye"></i></a>
                                    @if ($t->status === 'pending')
                                        @if ($isHrAdm)
                                            <form action="{{ route('trips.approve', $t) }}" method="POST" class="d-inline">@csrf @method('PUT')
                                                <button class="btn btn-sm btn-success" onclick="return confirm('Setujui trip ini?')"><i class="fas fa-check"></i></button>
                                            </form>
                                            <form action="{{ route('trips.reject', $t) }}" method="POST" class="d-inline">@csrf @method('PUT')
                                                <button class="btn btn-sm btn-danger" onclick="return confirm('Tolak trip ini?')"><i class="fas fa-times"></i></button>
                                            </form>
                                        @endif
                                        @if (!$isHrAdm || (auth()->user()->employee && auth()->user()->employee->id === $t->employee_id))
                                            <a class="btn btn-sm btn-warning" href="{{ route('trips.edit', $t) }}"><i class="fas fa-pen"></i></a>
                                            <form action="{{ route('trips.destroy', $t) }}" method="POST" class="d-inline">@csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus pengajuan ini?')"><i class="fas fa-trash"></i></button>
                                            </form>
                                        @endif
                                    @endif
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

        <div class="card-footer">{{ $items->links() }}</div>
    </div>
@endsection
