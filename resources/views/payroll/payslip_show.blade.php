@extends('layouts.adminlte')
@section('title', 'Payslip ' . $payslip->employee_name)
@section('page-title', 'Payslip ' . $payslip->employee_name)

@section('content')
    @if (session('ok'))
        <div class="alert alert-success">{{ session('ok') }}</div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-3"><b>NIK</b>
                    <div>{{ $payslip->nik }}</div>
                </div>
                <div class="col-md-3"><b>Nama</b>
                    <div>{{ $payslip->employee_name }}</div>
                </div>
                <div class="col-md-3"><b>Rekening</b>
                    <div>{{ $payslip->payroll_bank }} {{ $payslip->payroll_account }}</div>
                </div>
                <div class="col-md-3"><b>Hire Date</b>
                    <div>{{ $payslip->hire_date?->format('d M Y') ?? '—' }}</div>
                </div>
                <div class="col-md-3"><b>Jabatan</b>
                    <div>{{ $payslip->position ?? '—' }}</div>
                </div>
                <div class="col-md-3"><b>Lokasi</b>
                    <div>{{ $payslip->work_location ?? '—' }}</div>
                </div>
                <div class="col-md-3"><b>Hari Kerja</b>
                    <div>{{ $payslip->work_days_actual }} / {{ $payslip->work_days_default }}</div>
                </div>
                <div class="col-md-3"><b>Absen</b>
                    <div>{{ $payslip->absent_days }}</div>
                </div>
                <div class="col-md-3"><b>Terlambat</b>
                    <div>{{ $payslip->late_count }} (forgiven: {{ $payslip->late_forgiven }})</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><b>Pendapatan</b></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('payroll.payslips.update', [$period, $payslip]) }}">
                        @csrf @method('PUT')
                        <div class="row g-2">
                            @php
                                $money = fn($v) => 'Rp ' . number_format($v, 0, ',', '.');
                            @endphp
                            <div class="col-md-6"><label class="form-label">Gaji Pokok</label>
                                <input name="basic_salary" type="number" step="0.01" class="form-control" value="{{ $payslip->basic_salary }}">
                            </div>
                            <div class="col-md-6"><label class="form-label">Tunjangan Grading</label>
                                <input name="allow_grade" type="number" step="0.01" class="form-control" value="{{ $payslip->allow_grade }}">
                            </div>
                            <div class="col-md-6"><label class="form-label">Tunjangan Jabatan</label>
                                <input name="allow_position" type="number" step="0.01" class="form-control" value="{{ $payslip->allow_position }}">
                            </div>

                            <div class="col-12">
                                <hr>
                            </div>

                            <div class="col-md-6"><label class="form-label">Tunjangan Operational</label>
                                <input name="allow_operational" type="number" step="0.01" class="form-control" value="{{ $payslip->allow_operational }}">
                            </div>
                            <div class="col-md-6"><label class="form-label">Tunjangan Kos</label>
                                <input name="allow_kos" type="number" step="0.01" class="form-control" value="{{ $payslip->allow_kos }}">
                            </div>
                            <div class="col-md-6"><label class="form-label">Tunjangan BBM</label>
                                <input name="allow_bbm" type="number" step="0.01" class="form-control" value="{{ $payslip->allow_bbm }}">
                            </div>
                            <div class="col-md-6"><label class="form-label">Tunjangan Lain-lain</label>
                                <input name="allow_other" type="number" step="0.01" class="form-control" value="{{ $payslip->allow_other }}">
                            </div>
                            <div class="col-md-6"><label class="form-label">Tunjangan Fasilitas</label>
                                <input name="allow_facility" type="number" step="0.01" class="form-control" value="{{ $payslip->allow_facility }}">
                            </div>
                            <div class="col-md-6"><label class="form-label">Rapelan</label>
                                <input name="allow_rapelan" type="number" step="0.01" class="form-control" value="{{ $payslip->allow_rapelan }}">
                            </div>
                        </div>
                        <div class="mt-3"><button class="btn btn-primary">Simpan</button></div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><b>Potongan & Ringkasan</b></div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-md-6">Denda Keterlambatan</div>
                        <div class="col-md-6 text-end">{{ $money($payslip->penalty_late) }}</div>
                        <div class="col-md-6">Potongan Absen</div>
                        <div class="col-md-6 text-end">{{ $money($payslip->deduction_absent) }}</div>
                        <div class="col-md-6">BPJS Kes (Emp.)</div>
                        <div class="col-md-6 text-end">{{ $money($payslip->deduction_bpjs_kes) }}</div>
                        <div class="col-md-6">BPJS TK (Emp.)</div>
                        <div class="col-md-6 text-end">{{ $money($payslip->deduction_bpjs_tk) }}</div>
                        <div class="col-md-6">Potongan Piutang</div>
                        <div class="col-md-6 text-end">{{ $money($payslip->deduction_loan) }}</div>
                        <div class="col-md-6">Iuran Pinj & Tab KIGB</div>
                        <div class="col-md-6 text-end">{{ $money($payslip->deduction_kigb) }}</div>

                        <div class="col-12">
                            <hr>
                        </div>
                        <div class="col-md-6">Lembur ({{ $payslip->ot_hours_effective }} jam ef.)</div>
                        <div class="col-md-6 text-end">{{ $money($payslip->ot_amount) }}</div>

                        <div class="col-12">
                            <hr>
                        </div>
                        <div class="col-md-6"><b>Total Pendapatan</b></div>
                        <div class="col-md-6 text-end">{{ $money($payslip->gross_income) }}</div>
                        <div class="col-md-6"><b>Total Potongan</b></div>
                        <div class="col-md-6 text-end">{{ $money($payslip->total_deduction) }}</div>
                        <div class="col-md-6"><b>Penerimaan Bersih</b></div>
                        <div class="col-md-6 text-end"><span class="badge bg-primary">{{ $money($payslip->net_income) }}</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
