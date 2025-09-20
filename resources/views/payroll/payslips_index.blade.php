@extends('layouts.adminlte')
@section('title', 'Payslips ' . $period->label)
@section('page-title', 'Payslips ' . $period->label)

@section('content')
    <form class="row g-2 mb-3">
        <div class="col-md-4">
            <input name="q" class="form-control" value="{{ $q }}" placeholder="Cari nama/NIK">
        </div>
        <div class="col-md-2 d-grid">
            <button class="btn btn-outline-primary">Filter</button>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped mb-0 align-middle">
                <thead>
                    <tr>
                        <th>NIK</th>
                        <th>Nama</th>
                        <th>Net</th>
                        <th>Telat</th>
                        <th>Absen</th>
                        <th>OT (jam)</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $ps)
                        <tr>
                            <td>{{ $ps->nik }}</td>
                            <td>{{ $ps->employee_name }}</td>
                            <td><span class="badge bg-primary">Rp {{ number_format($ps->net_income, 0, ',', '.') }}</span></td>
                            <td>{{ $ps->late_count }}</td>
                            <td>{{ $ps->absent_days }}</td>
                            <td>{{ $ps->ot_hours_effective }}</td>
                            <td class="text-end">
                                <a href="{{ route('payroll.payslips.show', [$period, $ps]) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $items->links() }}</div>
    </div>
@endsection
