@csrf
<div class="row g-3">
    <div class="col-md-3">
        <label class="form-label">Tanggal</label>
        <input type="date" name="date" value="{{ old('date', optional($holiday->date)->format('Y-m-d')) }}" class="form-control @error('date') is-invalid @enderror" required>
        @error('date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-5">
        <label class="form-label">Nama</label>
        <input type="text" name="name" value="{{ old('name', $holiday->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="100">
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Tipe</label>
        <select name="type" class="form-select @error('type') is-invalid @enderror" required>
            <option value="">-- Pilih --</option>
            <option value="HB" @selected(old('type', $holiday->type) === 'HB')>HB — Hari Besar Nasional</option>
            <option value="OF" @selected(old('type', $holiday->type) === 'OF')>OF — Hari Libur</option>
        </select>
        @error('type')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route('holidays.index') }}" class="btn btn-light">Batal</a>
</div>
