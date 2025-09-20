@csrf
<div class="row g-3">
    <div class="col-md-5">
        <label class="form-label">Karyawan</label>
        <select name="employee_id" class="form-select @error('employee_id') is-invalid @enderror" required>
            <option value="">-- Pilih --</option>
            @foreach ($employees as $e)
                <option value="{{ $e->id }}" @selected(old('employee_id') == $e->id)>
                    {{ $e->full_name }} — {{ $e->nik }}
                </option>
            @endforeach
        </select>
        @error('employee_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">Tipe</label>
        <select name="type" class="form-select @error('type') is-invalid @enderror" required>
            <option value="">-- Pilih --</option>
            <option value="SD" @selected(old('type') === 'SD')>SD — Sakit (dokter)</option>
            <option value="CT" @selected(old('type') === 'CT')>CT — Cuti Tahunan</option>
            <option value="CTD" @selected(old('type') === 'CTD')>CTD — Cuti Tidak Dibayar</option>
        </select>
        @error('type')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-2">
        <label class="form-label">Mulai</label>
        <input type="date" name="start_date" value="{{ old('start_date') }}" class="form-control @error('start_date') is-invalid @enderror" required>
        @error('start_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-2">
        <label class="form-label">Sampai</label>
        <input type="date" name="end_date" value="{{ old('end_date') }}" class="form-control @error('end_date') is-invalid @enderror" required>
        @error('end_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label class="form-label">Alasan (opsional)</label>
        <input type="text" name="reason" value="{{ old('reason') }}" class="form-control @error('reason') is-invalid @enderror" maxlength="255">
        @error('reason')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label class="form-label">Lampiran (opsional)</label>
        <input type="file" name="attachment" class="form-control @error('attachment') is-invalid @enderror">
        @error('attachment')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
<div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary">Simpan & Terapkan</button>
    <a href="{{ route('adjustments.index') }}" class="btn btn-light">Batal</a>
</div>
