@extends('layouts.adminlte')
@section('title', 'Detail Trip')
@section('page-title', 'Detail Trip')

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="fw-bold">Karyawan</div>{{ $trip->employee?->full_name }} <span class="text-muted">({{ $trip->employee?->nik }})</span>
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Rentang</div>{{ $trip->start_date->format('d M Y') }} – {{ $trip->end_date->format('d M Y') }}
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Tujuan</div>{{ $trip->destination }}
                </div>
                <div class="col-md-2">
                    <div class="fw-bold">Status</div><span class="badge {{ ['pending' => 'bg-warning text-dark', 'approved' => 'bg-success', 'rejected' => 'bg-danger'][$trip->status] }}">{{ ucfirst($trip->status) }}</span>
                </div>

                <div class="col-md-3">
                    <div class="fw-bold">Tarif</div>{{ $trip->rate?->name }}
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Hari (kalender)</div>{{ $trip->days }}
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Kendaraan Kantor?</div>{{ $trip->use_office_vehicle ? 'Ya' : 'Tidak' }}
                </div>

                <div class="col-md-3">
                    <div class="fw-bold">Uang Saku</div>Rp {{ number_format($trip->amount_pocket, 0, ',', '.') }}
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Uang Makan</div>Rp {{ number_format($trip->amount_meal, 0, ',', '.') }}
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Transport</div>Rp {{ number_format($trip->amount_transport, 0, ',', '.') }}
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Hotel</div>Rp {{ number_format($trip->amount_hotel, 0, ',', '.') }}
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Total</div><span class="badge bg-primary">Rp {{ number_format($trip->amount_total, 0, ',', '.') }}</span>
                </div>

                @if ($trip->attachment_path)
                    <div class="col-12">
                        <div class="fw-bold">Lampiran</div><a target="_blank" href="{{ asset('storage/' . $trip->attachment_path) }}">Lihat</a>
                    </div>
                @endif

                @if ($trip->approver)
                    <div class="col-md-4">
                        <div class="fw-bold">Disetujui oleh</div>{{ $trip->approver?->name }}
                    </div>
                    <div class="col-md-4">
                        <div class="fw-bold">Waktu Approve</div>{{ $trip->approved_at?->format('d M Y H:i') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
