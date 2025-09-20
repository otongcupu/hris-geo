@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Nama Paket</label>
        <input name="name" value="{{ old('name', $rate->name ?? '') }}" class="form-control" required maxlength="80">
    </div>
    <div class="col-md-3">
        <label class="form-label">Uang Saku/Hari</label>
        <input type="number" step="0.01" name="daily_pocket" value="{{ old('daily_pocket', $rate->daily_pocket ?? 0) }}" class="form-control" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Uang Makan/Hari</label>
        <input type="number" step="0.01" name="daily_meal" value="{{ old('daily_meal', $rate->daily_meal ?? 0) }}" class="form-control" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Transport/Hari</label>
        <input type="number" step="0.01" name="daily_transport" value="{{ old('daily_transport', $rate->daily_transport ?? 0) }}" class="form-control" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Plafon Hotel/Malam (opsional)</label>
        <input type="number" step="0.01" name="hotel_cap" value="{{ old('hotel_cap', $rate->hotel_cap ?? '') }}" class="form-control">
    </div>
    <div class="col-md-3 d-flex align-items-center">
        <div class="form-check mt-4">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active" @checked(old('is_active', $rate->is_active ?? true))>
            <label class="form-check-label" for="active">Aktif</label>
        </div>
    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route('trip-rates.index') }}" class="btn btn-light">Batal</a>
</div>
