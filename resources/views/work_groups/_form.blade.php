@php
    $labels = [['bit' => 1, 'text' => 'Senin'], ['bit' => 2, 'text' => 'Selasa'], ['bit' => 4, 'text' => 'Rabu'], ['bit' => 8, 'text' => 'Kamis'], ['bit' => 16, 'text' => 'Jumat'], ['bit' => 32, 'text' => 'Sabtu'], ['bit' => 64, 'text' => 'Minggu']];
    // Ambil nilai terpilih: prioritas old('days') saat validasi gagal, kalau tidak pakai $selectedDays (dari controller)
    $checked = collect(old('days', $selectedDays ?? []))
        ->map(fn($v) => (int) $v)
        ->all();
@endphp

@csrf
<div class="mb-3">
    <label class="form-label">Nama Work Group</label>
    <input type="text" name="name" value="{{ old('name', $wg->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="50">
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-2">
    <label class="form-label d-block">Hari Kerja</label>
    <div class="row g-2">
        @foreach ($labels as $item)
            <div class="col-6 col-md-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="days[]" value="{{ $item['bit'] }}" id="d{{ $item['bit'] }}" @checked(in_array($item['bit'], $checked))>
                    <label class="form-check-label" for="d{{ $item['bit'] }}">{{ $item['text'] }}</label>
                </div>
            </div>
        @endforeach
    </div>
    @error('work_days_mask')
        <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror

    <div class="mt-2 d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="presetDays('monfri')">Mon–Fri</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="presetDays('monsat')">Mon–Sat</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="presetDays('all')">All</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="presetDays('none')">None</button>
    </div>
</div>

<div class="d-flex gap-2 mt-3">
    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route('work-groups.index') }}" class="btn btn-light">Batal</a>
</div>

@push('scripts')
    <script>
        const mapBits = [1, 2, 4, 8, 16, 32, 64];

        function setChecked(bits) {
            mapBits.forEach(b => {
                const el = document.getElementById('d' + b);
                if (el) el.checked = bits.includes(b);
            });
        }

        function presetDays(type) {
            if (type === 'monfri') setChecked([1, 2, 4, 8, 16]);
            else if (type === 'monsat') setChecked([1, 2, 4, 8, 16, 32]);
            else if (type === 'all') setChecked([1, 2, 4, 8, 16, 32, 64]);
            else setChecked([]);
        }
    </script>
@endpush
