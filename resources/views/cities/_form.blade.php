@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Nama Kota</label>
        <input type="text" name="name" value="{{ old('name', $city->name) }}" class="form-control @error('name') is-invalid @enderror" required>
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Provinsi</label>
        <input type="text" name="province" value="{{ old('province', $city->province) }}" class="form-control @error('province') is-invalid @enderror" required>
        @error('province')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route('cities.index') }}" class="btn btn-light">Batal</a>
</div>
