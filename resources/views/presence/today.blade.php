@extends('layouts.adminlte')
@section('title', 'Presence Today')
@section('page-title', 'Presence')

@section('content')
    <div class="row">
        <div class="col-12">
            @if (session('ok'))
                <div class="alert alert-success">{{ session('ok') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger mb-2">{{ $errors->first() }}</div>
            @endif
        </div>
    </div>

    <div class="presence-grid">
        {{-- KAMERA --}}
        <div>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="fa-solid fa-camera me-2"></i>Kamera</h3>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div>
                            <div class="fw-semibold">Hari ini</div>
                            <div id="todayText" class="text-muted small">—</div>
                        </div>
                        <div class="text-end">
                            <div class="fw-semibold">Jam</div>
                            <div id="clock" class="fs-4 fw-bold">--:--:--</div>
                        </div>
                    </div>

                    <div id="camera" class="mb-2">
                        <video id="video" autoplay playsinline muted></video>
                        <img id="preview" alt="Preview">
                        <canvas id="canvas" class="d-none"></canvas>
                    </div>

                    <form id="tapForm" action="{{ route('presence.tap') }}" method="POST" enctype="multipart/form-data" class="mt-2">
                        @csrf
                        <input type="hidden" name="lat" id="lat">
                        <input type="hidden" name="lng" id="lng">
                        <input type="file" name="photo" id="photo" class="d-none" accept="image/*" capture="user">
                        <div class="d-flex gap-2">
                            <button id="tapBtn" type="button" class="btn btn-primary flex-grow-1">
                                <i class="fa-solid fa-fingerprint me-2"></i><span id="tapLabel">{{ $label }}</span>
                            </button>
                            <button id="retakeBtn" type="button" class="btn btn-outline-secondary d-none">
                                <i class="fa-solid fa-camera-rotate me-1"></i>Ulangi
                            </button>
                        </div>
                        <div id="hint" class="form-text mt-2">
                            Pastikan wajah terlihat jelas. Lokasi harus dalam radius area yang diizinkan.
                        </div>
                        <div id="geoStatus" class="small text-muted mt-1">Mengambil lokasi…</div>
                        <button id="refreshGeo" type="button" class="btn btn-outline-primary btn-sm">
                            <i class="fa-solid fa-location-crosshairs me-1"></i>Refresh Lokasi
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- PETA --}}
        <div>
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h3 class="card-title mb-0"><i class="fa-solid fa-map-location-dot me-2"></i>Lokasi</h3>
                    <span class="badge bg-info">Mode: {{ $label }}</span>
                </div>
                <div class="card-body">
                    <div id="map" style="height: 420px;"></div>
                    <div class="mt-2">
                        <div class="fw-semibold mb-1">Lokasi Diizinkan</div>
                        <ul class="small mb-0">
                            @foreach ($allowed as $a)
                                <li>{{ $a['name'] }} <span class="text-muted">({{ $a['code'] }}, r={{ $a['r'] }}m)</span></li>
                            @endforeach
                            @if (empty($allowed))
                                <li class="text-danger">Tidak ada lokasi diizinkan.</li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('head')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    @endpush

    @push('scripts')
        {{-- 1) Leaflet JS dari CDN (global L) --}}
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin></script>

        {{-- 2) Script aplikasi (TANPA src) --}}
        <script>
            // --- CLOCK & DATE ---
            const clockEl = document.getElementById('clock');
            const todayEl = document.getElementById('todayText');
            const fmtDate = new Intl.DateTimeFormat('id-ID', {
                weekday: 'long',
                day: '2-digit',
                month: 'long',
                year: 'numeric'
            });
            const fmtTime = new Intl.DateTimeFormat('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            });
            const tick = () => {
                const n = new Date();
                clockEl.textContent = fmtTime.format(n);
                todayEl.textContent = fmtDate.format(n);
            };
            tick();
            setInterval(tick, 1000);

            // --- ELEMEN & STATE ---
            const video = document.getElementById('video');
            const canvas = document.getElementById('canvas');
            const preview = document.getElementById('preview');
            const tapBtn = document.getElementById('tapBtn');
            const retake = document.getElementById('retakeBtn');
            const photoIn = document.getElementById('photo');
            const form = document.getElementById('tapForm');
            const geoText = document.getElementById('geoStatus');
            const latIn = document.getElementById('lat');
            const lngIn = document.getElementById('lng');
            const refreshBtn = document.getElementById('refreshGeo');

            const allowed = @json($allowed ?? []); // [{id,code,name,lat,lng,r}, ...]
            let stream = null,
                capturing = false;
            let currentPos = null,
                radiusOk = false;
            let map = null,
                userMarker = null;

            // --- CAMERA ---
            async function startCamera() {
                try {
                    stream = await navigator.mediaDevices.getUserMedia({
                        video: {
                            facingMode: 'user',
                            width: {
                                ideal: 1280
                            },
                            height: {
                                ideal: 720
                            }
                        },
                        audio: false
                    });
                    video.srcObject = stream;
                    video.classList.remove('d-none');
                    preview.style.display = 'none';
                    retake.classList.add('d-none');
                } catch (e) {
                    console.error('Camera error:', e);
                    document.getElementById('hint').innerHTML = 'Kamera tidak tersedia. Gunakan unggah foto.';
                    photoIn.classList.remove('d-none');
                }
            }

            // --- GEO utils ---
            function haversine(a, b) {
                const R = 6371000,
                    TO = d => d * Math.PI / 180;
                const dLat = TO(b.lat - a.lat),
                    dLng = TO(b.lng - a.lng);
                const s1 = Math.sin(dLat / 2),
                    s2 = Math.sin(dLng / 2);
                const A = s1 * s1 + Math.cos(TO(a.lat)) * Math.cos(TO(b.lat)) * s2 * s2;
                return 2 * R * Math.asin(Math.min(1, Math.sqrt(A)));
            }

            function checkRadius(pos) {
                if (!allowed.length) return false;
                return allowed.some(l => haversine(pos, {
                    lat: l.lat,
                    lng: l.lng
                }) <= l.r);
            }

            function getPositionOnce(opts) {
                return new Promise((resolve, reject) =>
                    navigator.geolocation.getCurrentPosition(
                        p => resolve({
                            lat: p.coords.latitude,
                            lng: p.coords.longitude
                        }),
                        reject, opts
                    )
                );
            }

            // --- MAP: init lebih dulu, tanpa nunggu posisi ---
            function initMapBase() {
                if (map) return;
                const center = allowed.length ? {
                    lat: allowed[0].lat,
                    lng: allowed[0].lng,
                    zoom: 15
                } : {
                    lat: 0,
                    lng: 0,
                    zoom: 2
                };

                map = L.map('map', {
                        zoomControl: true,
                        attributionControl: false
                    })
                    .setView([center.lat, center.lng], center.zoom);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19
                }).addTo(map);

                // gambar lingkaran radius
                allowed.forEach(l =>
                    L.circle([l.lat, l.lng], {
                        radius: l.r,
                        color: '#0d6efd',
                        weight: 1,
                        fillOpacity: .08
                    })
                    .addTo(map).bindTooltip(l.name)
                );

                // perbaiki layout canvas Leaflet
                setTimeout(() => map.invalidateSize(), 100);
                window.addEventListener('resize', () => map && map.invalidateSize());
            }

            function updateUser(markerPos) {
                if (!map) return;
                if (!userMarker) {
                    userMarker = L.circleMarker([markerPos.lat, markerPos.lng], {
                        radius: 8,
                        color: '#dc3545',
                        weight: 2,
                        fillOpacity: .9
                    }).addTo(map);
                } else {
                    userMarker.setLatLng([markerPos.lat, markerPos.lng]);
                }
                userMarker.setStyle({
                    color: radiusOk ? '#198754' : '#dc3545'
                });
            }

            function fitNiceView(markerPos) {
                if (!map) return;
                const b = L.latLngBounds([]);
                allowed.forEach(l => b.extend([l.lat, l.lng]));
                if (markerPos) b.extend([markerPos.lat, markerPos.lng]);
                if (b.isValid()) map.fitBounds(b.pad(0.2));
            }

            // --- Button state ---
            function setBtnState(pending = false) {
                tapBtn.disabled = pending || !currentPos || !radiusOk || capturing;
                const base = tapBtn.getAttribute('data-base-label') || @json($label);
                tapBtn.innerHTML = tapBtn.disabled ?
                    '<i class="fa-solid fa-location-crosshairs me-2"></i>Menunggu lokasi…' :
                    `<i class="fa-solid fa-fingerprint me-2"></i>${base}`;
            }

            // --- Bootstrap GEO ---
            async function bootstrapGeo() {
                initMapBase(); // peta selalu tampil

                if (!('geolocation' in navigator)) {
                    geoText.textContent = 'Geolocation tidak didukung browser.';
                    setBtnState(true);
                    fitNiceView(null);
                    return;
                }

                try {
                    geoText.textContent = 'Mengambil lokasi…';
                    setBtnState(true);
                    currentPos = await getPositionOnce({
                        enableHighAccuracy: true,
                        timeout: 8000,
                        maximumAge: 30000
                    });
                } catch (_) {
                    try {
                        geoText.textContent = 'Mengambil lokasi (cepat)…';
                        currentPos = await getPositionOnce({
                            enableHighAccuracy: false,
                            timeout: 5000,
                            maximumAge: 120000
                        });
                    } catch (e2) {
                        geoText.textContent = 'Gagal mengambil lokasi. Tekan Refresh.';
                        setBtnState(false);
                        fitNiceView(null);
                        return;
                    }
                }

                latIn.value = currentPos.lat;
                lngIn.value = currentPos.lng;
                radiusOk = checkRadius(currentPos);
                geoText.textContent = radiusOk ? 'Lokasi OK di dalam radius.' : 'Anda di luar radius lokasi.';
                updateUser(currentPos);
                fitNiceView(currentPos);
                setBtnState(false);

                navigator.geolocation.watchPosition(p => {
                    currentPos = {
                        lat: p.coords.latitude,
                        lng: p.coords.longitude
                    };
                    latIn.value = currentPos.lat;
                    lngIn.value = currentPos.lng;
                    radiusOk = checkRadius(currentPos);
                    geoText.textContent = radiusOk ? 'Lokasi OK di dalam radius.' : 'Anda di luar radius lokasi.';
                    updateUser(currentPos);
                    setBtnState(false);
                }, null, {
                    enableHighAccuracy: false,
                    maximumAge: 15000
                });
            }

            // --- Events ---
            if (refreshBtn) refreshBtn.addEventListener('click', bootstrapGeo);

            tapBtn.addEventListener('click', async () => {
                if (!stream || !currentPos || !radiusOk) return;
                capturing = true;
                setBtnState();

                const vw = video.videoWidth || 1280,
                    vh = video.videoHeight || 720;
                canvas.width = vw;
                canvas.height = vh;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(video, 0, 0, vw, vh);

                canvas.toBlob(blob => {
                    if (!blob) {
                        capturing = false;
                        setBtnState();
                        return;
                    }
                    preview.src = URL.createObjectURL(blob);
                    preview.style.display = 'block';
                    video.classList.add('d-none');
                    retake.classList.remove('d-none');

                    const file = new File([blob], `presence_${Date.now()}.jpg`, {
                        type: 'image/jpeg'
                    });
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    photoIn.files = dt.files;

                    form.submit();
                }, 'image/jpeg', 0.9);
            });

            retake.addEventListener('click', () => {
                preview.style.display = 'none';
                video.classList.remove('d-none');
                retake.classList.add('d-none');
                capturing = false;
                setBtnState();
            });

            // --- Start ---
            startCamera();
            tapBtn.setAttribute('data-base-label', @json($label));
            setBtnState();
            bootstrapGeo();
        </script>
    @endpush
@endsection
