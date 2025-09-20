@extends('layouts.adminlte')
@section('title', 'Payroll Summary')
@section('page-title', 'Payroll Summary Report')

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form class="row g-2 align-items-end" method="get" action="{{ route('reports.payroll.summary') }}">
                <div class="col-md-4">
                    <label class="form-label">Periode</label>
                    <select name="period_id" class="form-select">
                        @foreach ($periods as $p)
                            <option value="{{ $p->id }}" @selected(optional($period)->id == $p->id)>{{ $p->label }} ({{ $p->start_date->format('d M') }}–{{ $p->end_date->format('d M Y') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Cari Nama/NIK</label>
                    <input class="form-control" name="q" value="{{ request('q') }}">
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn btn-outline-primary"><i class="fas fa-filter me-1"></i> Tampilkan</button>
                </div>
                <div class="col-md-2 d-grid">
                    @if ($period)
                        <a class="btn btn-primary" href="{{ route('reports.payroll.summary.csv', ['period_id' => $period->id] + request()->only('q')) }}"><i class="fas fa-download me-1"></i> Export CSV</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if ($period)
        <div class="card">
            <div class="table-responsive">
                <table class="table table-striped table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>NIK</th>
                            <th>Nama</th>
                            <th>Gaji Pokok</th>
                            <th>T.Grading</th>
                            <th>T.Jabatan</th>
                            <th>Lembur</th>
                            <th>Denda Telat</th>
                            <th>Pot. Absen</th>
                            <th>BPJS Kes</th>
                            <th>BPJS TK</th>
                            <th><span class="text-success">Gross</span></th>
                            <th><span class="text-danger">Potongan</span></th>
                            <th><span class="text-primary">Net</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $money = fn($v) => 'Rp ' . number_format($v, 0, ',', '.');
                        @endphp
                        @forelse($items as $ps)
                            <tr>
                                <td>{{ $ps->nik }}</td>
                                <td>{{ $ps->employee_name }}</td>
                                <td>{{ $money($ps->basic_salary) }}</td>
                                <td>{{ $money($ps->allow_grade) }}</td>
                                <td>{{ $money($ps->allow_position) }}</td>
                                <td>{{ $money($ps->ot_amount) }}</td>
                                <td>{{ $money($ps->penalty_late) }}</td>
                                <td>{{ $money($ps->deduction_absent) }}</td>
                                <td>{{ $money($ps->deduction_bpjs_kes) }}</td>
                                <td>{{ $money($ps->deduction_bpjs_tk) }}</td>
                                <td class="text-success">{{ $money($ps->gross_income) }}</td>
                                <td class="text-danger">{{ $money($ps->total_deduction) }}</td>
                                <td class="text-primary fw-bold">{{ $money($ps->net_income) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="text-center py-4">Tidak ada payslip.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="5" class="text-end">Total:</th>
                            <th>{{ $money($tot->ot) }}</th>
                            <th>{{ $money($tot->late) }}</th>
                            <th>{{ $money($tot->abs) }}</th>
                            <th>{{ $money($tot->kes) }}</th>
                            <th>{{ $money($tot->tk) }}</th>
                            <th class="text-success">{{ $money($tot->gross) }}</th>
                            <th class="text-danger">{{ $money($tot->ded) }}</th>
                            <th class="text-primary">{{ $money($tot->net) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
@endsection
