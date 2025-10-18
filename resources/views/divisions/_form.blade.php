@csrf
<div class="mb-3">
    <label class="form-label">Nama Division</label>
    <input type="text" name="name" value="{{ old('name', $division->name) }}" class="form-control @error('name') is-invalid @enderror" required>
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
<div class="d-flex gap-2">
    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route('divisions.index') }}" class="btn btn-light">Batal</a>
</div>
