@extends('layouts.adminlte')
@section('title', 'Presence Today')
@section('page-title', 'Presence')

@push('head')
    {{-- Leaflet (peta) via CDN agar cepat --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
@endpush

@section('content')
    @if (session('ok'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('ok') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="fw-bold">Hari ini: {{ now()->format('d M Y') }}</div>
                                <div class="text-muted small">
                                    Status: <span class="badge bg-secondary">{{ $presence->status?->code ?? '—' }}</span>
                                </div>
                            </div>
                            <div class="text-end small">
                                <div>CI: {{ $presence->check_in_at?->format('H:i:s') ?? '—' }}</div>
                                <div>CO: {{ $presence->check_out_at?->format('H:i:s') ?? '—' }}</div>
                            </div>
                        </div>
                    </div>

                    <form id="presenceForm" action="{{ route('presence.tap') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="lat" id="lat">
                        <input type="hidden" name="lng" id="lng">

                        <div class="mb-3">
                            <label class="form-label">Ambil Foto</label>
                            <input type="file" id="photo" name="photo" accept="image/*" capture="user" class="form-control @error('photo') is-invalid @enderror" required>
                            @error('photo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="mt-2">
                                <img id="preview" class="rounded d-none" style="max-width: 100%; height: auto;">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Koordinat</label>
                            <div class="input-group">
                                <input type="text" id="lat_view" class="form-control" placeholder="lat" readonly>
                                <input type="text" id="lng_view" class="form-control" placeholder="lng" readonly>
                                <button class="btn btn-outline-secondary" type="button" id="btn-refresh-gps">
                                    <i class="fas fa-location-crosshairs"></i>
                                </button>
                            </div>
                            <div class="form-text">Pastikan GPS aktif & izinkan lokasi.</div>
                        </div>

                        @php
                            $isCheckInWindow = app(\App\Services\AttendanceService::class)->isCheckInWindow(now());
                            $alreadyIn = !is_null($presence->check_in_at);
                            $alreadyOut = !is_null($presence->check_out_at);
                        @endphp

                        <button id="btn-submit" class="btn btn-primary w-100" @disabled(($isCheckInWindow && $alreadyIn) || (!$isCheckInWindow && $alreadyOut))>
                            {{ $label }}
                        </button>

                        @if (($isCheckInWindow && $alreadyIn) || (!$isCheckInWindow && $alreadyOut))
                            <div class="text-muted small mt-2">
                                @if ($isCheckInWindow && $alreadyIn)
                                    Anda sudah melakukan check-in hari ini.
                                @elseif(!$isCheckInWindow && $alreadyOut)
                                    Anda sudah melakukan check-out hari ini.
                                @endif
                            </div>
                        @endif
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <div id="map" style="height: 380px; border-radius: 12px;"></div>
                    <div class="small text-muted mt-2">
                        Area hijau = radius lokasi yang diizinkan. Marker biru = posisi Anda.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        // ====== Foto preview ======
        const photo = document.getElementById('photo');
        const preview = document.getElementById('preview');
        if (photo) {
            photo.addEventListener('change', () => {
                const f = photo.files?.[0];
                if (!f) return;
                const url = URL.createObjectURL(f);
                preview.src = url;
                preview.classList.remove('d-none');
            });
        }

        // ====== GPS + MAP ======
        const allowed = @json($allowed); // {id,code,name,lat,lng,r}
        let map, userMarker;

        function initMap(lat, lng) {
            if (!map) {
                map = L.map('map').setView([lat, lng], 17);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }).addTo(map);
            } else {
                map.setView([lat, lng], map.getZoom());
            }

            // user marker
            if (userMarker) userMarker.setLatLng([lat, lng]);
            else userMarker = L.marker([lat, lng], {
                title: 'Posisi Anda'
            }).addTo(map);

            // allowed areas
            allowed.forEach(a => {
                L.circle([a.lat, a.lng], {
                    radius: a.r,
                    color: '#28a745',
                    fillColor: '#28a745',
                    fillOpacity: 0.1
                }).addTo(map);
                L.marker([a.lat, a.lng], {
                    title: a.code + ' - ' + a.name
                }).addTo(map);
            });
        }

        function updateCoords(lat, lng) {
            document.getElementById('lat').value = lat;
            document.getElementById('lng').value = lng;
            document.getElementById('lat_view').value = lat;
            document.getElementById('lng_view').value = lng;
        }

        function getGPS() {
            if (!navigator.geolocation) {
                alert('Geolocation tidak didukung.');
                return;
            }
            navigator.geolocation.getCurrentPosition(pos => {
                const lat = pos.coords.latitude.toFixed(6);
                const lng = pos.coords.longitude.toFixed(6);
                updateCoords(lat, lng);
                initMap(lat, lng);
            }, err => {
                alert('Gagal mengambil lokasi: ' + err.message);
            }, {
                enableHighAccuracy: true,
                timeout: 12000
            });
        }

        document.getElementById('btn-refresh-gps').addEventListener('click', getGPS);
        // ambil GPS saat halaman load
        getGPS();

        // ====== Proteksi submit: wajib ada GPS & Foto ======
        document.getElementById('presenceForm').addEventListener('submit', function(e) {
            const lat = document.getElementById('lat').value;
            const lng = document.getElementById('lng').value;
            if (!lat || !lng) {
                e.preventDefault();
                alert('Koordinat belum terbaca. Tekan tombol GPS lalu coba lagi.');
            } else if (!photo.files?.length) {
                e.preventDefault();
                alert('Foto belum diambil.');
            }
        });
    </script>
@endpush
