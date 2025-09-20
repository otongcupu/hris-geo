@extends('layouts.adminlte')
@section('title', 'Detail Cuti')
@section('page-title', 'Detail Cuti')

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="fw-bold">Karyawan</div>{{ $lr->employee?->full_name }} <span class="text-muted">({{ $lr->employee?->nik }})</span>
                </div>
                <div class="col-md-2">
                    <div class="fw-bold">Tipe</div>{{ $lr->type }}
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Rentang</div>{{ $lr->start_date->format('d M Y') }} – {{ $lr->end_date->format('d M Y') }}
                </div>
                <div class="col-md-1">
                    <div class="fw-bold">Hari</div>{{ $lr->days }}
                </div>
                <div class="col-md-2">
                    <div class="fw-bold">Status</div><span class="badge {{ ['pending' => 'bg-warning text-dark', 'approved' => 'bg-success', 'rejected' => 'bg-danger'][$lr->status] }}">{{ ucfirst($lr->status) }}</span>
                </div>
                <div class="col-12">
                    <div class="fw-bold">Alasan</div>{{ $lr->reason ?? '—' }}
                </div>
                @if ($lr->attachment_path)
                    <div class="col-12">
                        <div class="fw-bold">Lampiran</div><a href="{{ asset('storage/' . $lr->attachment_path) }}" target="_blank">Lihat lampiran</a>
                    </div>
                @endif
                @if ($lr->approver)
                    <div class="col-md-4">
                        <div class="fw-bold">Disetujui oleh</div>{{ $lr->approver->name }}
                    </div>
                    <div class="col-md-4">
                        <div class="fw-bold">Waktu Approve</div>{{ $lr->approved_at?->format('d M Y H:i') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
