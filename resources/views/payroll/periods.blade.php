@extends('layouts.adminlte')
@section('title', 'Payroll Periods')
@section('page-title', 'Payroll Periods')

@section('content')
    <div class="d-flex justify-content-end mb-2">
        <a href="{{ route('payroll.periods.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Buat Periode</a>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Label</th>
                        <th>Rentang</th>
                        <th>Pay Date</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($periods as $p)
                        <tr>
                            <td>{{ $p->label }}</td>
                            <td>{{ $p->start_date->format('d M Y') }} – {{ $p->end_date->format('d M Y') }}</td>
                            <td>{{ $p->pay_date?->format('d M Y') ?? '—' }}</td>
                            <td><span class="badge bg-light text-dark">{{ ucfirst($p->status) }}</span></td>
                            <td class="text-end"><a href="{{ route('payroll.payslips', $p) }}" class="btn btn-sm btn-outline-primary">Lihat Slip</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $periods->links() }}</div>
    </div>
@endsection
