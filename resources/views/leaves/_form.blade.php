@csrf
<div class="row g-3">
    <div class="col-md-3">
        <label class="form-label">Tipe Cuti</label>
        <select name="type" id="type" class="form-select @error('type') is-invalid @enderror" required>
            <option value="">-- Pilih --</option>
            <option value="CT" @selected(old('type', $lr->type ?? '') === 'CT')>CT — Cuti Tahunan</option>
            <option value="CK" @selected(old('type', $lr->type ?? '') === 'CK')>CK — Cuti Khusus</option>
        </select>
        @error('type')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Mulai</label>
        <input type="date" name="start_date" id="start_date" value="{{ old('start_date', optional($lr->start_date ?? null)->format('Y-m-d')) }}" class="form-control @error('start_date') is-invalid @enderror" required>
        @error('start_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Sampai</label>
        <input type="date" name="end_date" id="end_date" value="{{ old('end_date', optional($lr->end_date ?? null)->format('Y-m-d')) }}" class="form-control @error('end_date') is-invalid @enderror" required>
        @error('end_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Lampiran (opsional)</label>
        <input type="file" name="attachment" class="form-control @error('attachment') is-invalid @enderror">
        @error('attachment')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        @isset($lr->attachment_path)
            <div class="small mt-1"><a href="{{ asset('storage/' . $lr->attachment_path) }}" target="_blank">Lihat lampiran</a></div>
        @endisset
    </div>

    <div class="col-12">
        <label class="form-label">Alasan</label>
        <input type="text" name="reason" value="{{ old('reason', $lr->reason ?? '') }}" class="form-control @error('reason') is-invalid @enderror" maxlength="255" placeholder="(opsional)">
        @error('reason')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

@push('scripts')
    <script>
        function setMinDate() {
            const type = document.getElementById('type').value;
            const sd = document.getElementById('start_date');
            const ed = document.getElementById('end_date');
            const today = new Date();
            const pad = n => String(n).padStart(2, '0');

            function toYMD(d) {
                return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
            }

            if (type === 'CT') {
                const min = new Date();
                min.setDate(today.getDate() + 7);
                sd.min = toYMD(min);
                if (sd.value && sd.value < sd.min) sd.value = sd.min;
            } else {
                sd.removeAttribute('min');
            }

            if (sd.value) {
                ed.min = sd.value;
            }
        }
        document.getElementById('type').addEventListener('change', setMinDate);
        document.getElementById('start_date').addEventListener('change', setMinDate);
        window.addEventListener('load', setMinDate);
    </script>
@endpush
