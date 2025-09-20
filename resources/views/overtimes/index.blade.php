@extends('layouts.adminlte')
@section('title', 'Overtime')
@section('page-title', 'Overtime Requests')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            @if (!in_array(auth()->user()->role, ['admin', 'hr']))
                <a href="{{ route('overtimes.create') }}" class="btn btn-primary">
                    <i class="fa-solid fa-plus me-1"></i> Ajukan Lembur
                </a>
            @endif
        </div>

        @if (in_array(auth()->user()->role, ['admin', 'hr']))
            <form method="get" class="row g-2">
                <div class="col-auto">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- Semua Status --</option>
                        @foreach (['pending', 'approved', 'rejected'] as $s)
                            <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm" placeholder="From">
                </div>
                <div class="col-auto">
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm" placeholder="To">
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-filter me-1"></i>Filter</button>
                </div>
            </form>
        @endif
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th>Jenis</th>
                        <th class="text-end">Jam</th>
                        <th class="text-end">Multiplier</th>
                        <th class="text-end">Payable</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        @if (in_array(auth()->user()->role, ['admin', 'hr']))
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                        <tr>
                            <td>{{ $r->start_at->format('d M Y') }}</td>
                            <td>{{ $r->start_at->format('H:i') }}–{{ $r->end_at->format('H:i') }}</td>
                            <td>
                                <span class="badge {{ $r->day_type === 'holiday' ? 'bg-danger-subtle text-danger border border-danger' : 'bg-primary-subtle text-primary border border-primary' }}">
                                    {{ ucfirst($r->day_type) }}
                                </span>
                            </td>
                            <td class="text-end">{{ number_format($r->hours, 2) }}</td>
                            <td class="text-end">{{ number_format($r->multiplier, 2) }}</td>
                            <td class="text-end fw-semibold">{{ number_format($r->payable_hours, 2) }}</td>
                            <td>{{ $r->reason ?? '—' }}</td>
                            <td>
                                @php $clr = ['pending'=>'warning','approved'=>'success','rejected'=>'secondary'][$r->status] ?? 'secondary'; @endphp
                                <span class="badge bg-{{ $clr }}">{{ ucfirst($r->status) }}</span>
                            </td>

                            @if (in_array(auth()->user()->role, ['admin', 'hr']))
                                <td class="text-nowrap">
                                    @if ($r->status === 'pending')
                                        <form action="{{ route('overtimes.approve', $r) }}" method="post" class="d-inline">
                                            @csrf @method('PUT')
                                            <button class="btn btn-success btn-sm"><i class="fa-solid fa-check"></i></button>
                                        </form>
                                        <form action="{{ route('overtimes.reject', $r) }}" method="post" class="d-inline">
                                            @csrf @method('PUT')
                                            <button class="btn btn-danger btn-sm"><i class="fa-solid fa-xmark"></i></button>
                                        </form>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Belum ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($rows->hasPages())
            <div class="card-footer">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
@endsection
