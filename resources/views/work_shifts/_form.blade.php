@csrf
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Nama Shift</label>
        <input type="text" name="name" value="{{ old('name', $ws->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="50">
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Jam Mulai</label>
        <input type="time" name="start_time" value="{{ old('start_time', $ws->start_time) }}" class="form-control @error('start_time') is-invalid @enderror" required>
        @error('start_time')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Jam Selesai</label>
        <input type="time" name="end_time" value="{{ old('end_time', $ws->end_time) }}" class="form-control @error('end_time') is-invalid @enderror" required>
        @error('end_time')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route('work-shifts.index') }}" class="btn btn-light">Batal</a>
</div>
