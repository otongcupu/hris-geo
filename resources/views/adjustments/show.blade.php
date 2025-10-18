@extends('layouts.adminlte')
@section('title', 'Detail Adjustment')
@section('page-title', 'Detail Adjustment')

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="fw-bold">Karyawan</div>
                    {{ $adjustment->employee?->full_name }} <span class="text-muted">({{ $adjustment->employee?->nik }})</span>
                </div>
                <div class="col-md-2">
                    <div class="fw-bold">Tipe</div> <span class="badge bg-light text-dark">{{ $adjustment->type }}</span>
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Rentang</div>
                    {{ $adjustment->start_date->format('d M Y') }} – {{ $adjustment->end_date->format('d M Y') }}
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Dibuat oleh</div> {{ $adjustment->creator?->name }}
                </div>
                <div class="col-12">
                    <div class="fw-bold">Alasan</div>
                    {{ $adjustment->reason ?? '—' }}
                </div>
                @if ($adjustment->attachment_path)
                    <div class="col-12">
                        <div class="fw-bold">Lampiran</div>
                        <a href="{{ asset('storage/' . $adjustment->attachment_path) }}" target="_blank">Lihat lampiran</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
