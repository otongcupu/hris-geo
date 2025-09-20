@extends('layouts.adminlte')
@section('title', 'Presence Detail')
@section('page-title', 'Presence Detail')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
@endpush

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="fw-bold">Tanggal</div>
                    <div>{{ $presence->date?->format('d M Y') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Karyawan</div>
                    <div>{{ $presence->employee?->full_name }} <span class="text-muted">({{ $presence->employee?->nik }})</span></div>
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Status</div>
                    <div>
                        @php
                            $badge = match ($presence->status?->badge_color) {
                                'red' => 'bg-danger',
                                'green' => 'bg-success',
                                'yellow' => 'bg-warning text-dark',
                                'white' => 'bg-light text-dark',
                                default => 'bg-secondary',
                            };
                        @endphp
                        <span class="badge {{ $badge }}">{{ $presence->status?->code }}</span>
                        <span class="text-muted">{{ $presence->status?->label }}</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="fw-bold">Keterangan</div>
                    <div>{{ $presence->remarks ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-bold">Check-in</div>
                <div class="card-body">
                    <div>Waktu: {{ $presence->check_in_at?->format('H:i:s') ?? '—' }}</div>
                    <div>Lokasi: {{ $presence->inLocation?->code ?? '—' }}</div>
                    <div>Koordinat: {{ $presence->check_in_lat ?? '—' }}, {{ $presence->check_in_lng ?? '—' }}</div>
                    @if ($presence->check_in_photo)
                        <img src="{{ asset('storage/' . $presence->check_in_photo) }}" class="mt-2 rounded" style="max-width:100%;height:auto">
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-bold">Check-out</div>
                <div class="card-body">
                    <div>Waktu: {{ $presence->check_out_at?->format('H:i:s') ?? '—' }}</div>
                    <div>Lokasi: {{ $presence->outLocation?->code ?? '—' }}</div>
                    <div>Koordinat: {{ $presence->check_out_lat ?? '—' }}, {{ $presence->check_out_lng ?? '—' }}</div>
                    @if ($presence->check_out_photo)
                        <img src="{{ asset('storage/' . $presence->check_out_photo) }}" class="mt-2 rounded" style="max-width:100%;height:auto">
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header fw-bold">Map</div>
        <div class="card-body">
            <div id="map" style="height: 420px; border-radius: 12px;"></div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        const ci = {
            lat: {{ $presence->check_in_lat ?? 'null' }},
            lng: {{ $presence->check_in_lng ?? 'null' }}
        };
        const co = {
            lat: {{ $presence->check_out_lat ?? 'null' }},
            lng: {{ $presence->check_out_lng ?? 'null' }}
        };

        const hasCI = ci.lat !== null && ci.lng !== null;
        const hasCO = co.lat !== null && co.lng !== null;

        const center = hasCI ? [ci.lat, ci.lng] : (hasCO ? [co.lat, co.lng] : [-6.200000, 106.816666]); // Jakarta fallback

        const map = L.map('map').setView(center, hasCI || hasCO ? 16 : 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        if (hasCI) {
            L.marker([ci.lat, ci.lng], {
                title: 'Check-in'
            }).addTo(map).bindPopup('Check-in');
        }
        if (hasCO) {
            L.marker([co.lat, co.lng], {
                title: 'Check-out'
            }).addTo(map).bindPopup('Check-out');
        }
    </script>
@endpush
