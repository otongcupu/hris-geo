@csrf
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Kode</label>
        <input type="text" name="code" value="{{ old('code', $location->code) }}" class="form-control text-uppercase @error('code') is-invalid @enderror" required>
        @error('code')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-8">
        <label class="form-label">Nama Lokasi</label>
        <input type="text" name="name" value="{{ old('name', $location->name) }}" class="form-control @error('name') is-invalid @enderror" required>
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Kota</label>
        <select name="city_id" class="form-select @error('city_id') is-invalid @enderror" required>
            <option value="">-- Pilih Kota --</option>
            @foreach ($cities as $c)
                <option value="{{ $c->id }}" @selected(old('city_id', $location->city_id) == $c->id)>
                    {{ $c->name }} — {{ $c->province }}
                </option>
            @endforeach
        </select>
        @error('city_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Latitude</label>
        <input type="number" step="0.000001" name="lat" value="{{ old('lat', $location->lat) }}" class="form-control @error('lat') is-invalid @enderror" required>
        @error('lat')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Longitude</label>
        <input type="number" step="0.000001" name="lng" value="{{ old('lng', $location->lng) }}" class="form-control @error('lng') is-invalid @enderror" required>
        @error('lng')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">Radius (meter)</label>
        <input type="number" name="radius_meters" value="{{ old('radius_meters', $location->radius_meters ?? 100) }}" class="form-control @error('radius_meters') is-invalid @enderror" required>
        @error('radius_meters')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-9 d-flex align-items-end gap-2">
        <button type="button" class="btn btn-outline-secondary" id="btn-geo">
            <i class="fas fa-location-crosshairs me-1"></i> Ambil Koordinat dari GPS
        </button>
        @php
            $lat = old('lat', $location->lat);
            $lng = old('lng', $location->lng);
        @endphp
        <a id="gmaps-link" target="_blank" class="btn btn-outline-info {{ $lat && $lng ? '' : 'disabled' }}" href="{{ $lat && $lng ? 'https://www.google.com/maps?q=' . $lat . ',' . $lng : '#' }}">
            <i class="fas fa-map-location-dot me-1"></i> Buka di Google Maps
        </a>
    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route('locations.index') }}" class="btn btn-light">Batal</a>
</div>

@push('scripts')
    <script>
        const btn = document.getElementById('btn-geo');
        if (btn) {
            btn.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    alert('Geolocation tidak didukung browser.');
                    return;
                }
                navigator.geolocation.getCurrentPosition(pos => {
                    const lat = pos.coords.latitude.toFixed(6);
                    const lng = pos.coords.longitude.toFixed(6);
                    document.querySelector('input[name="lat"]').value = lat;
                    document.querySelector('input[name="lng"]').value = lng;
                    const link = document.getElementById('gmaps-link');
                    if (link) {
                        link.classList.remove('disabled');
                        link.href = `https://www.google.com/maps?q=${lat},${lng}`;
                    }
                }, err => {
                    alert('Gagal mengambil lokasi: ' + err.message);
                }, {
                    enableHighAccuracy: true,
                    timeout: 10000
                });
            });
        }
    </script>
@endpush
