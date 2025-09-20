@csrf
<div class="row g-3">
    @php $isHrAdm = auth()->user() && in_array(auth()->user()->role,['admin','hr']); @endphp
    @if ($isHrAdm)
        <div class="col-md-6">
            <label class="form-label">Karyawan</label>
            <select name="employee_id" class="form-select">
                <option value="">(Saya)</option>
                @foreach (\App\Models\Employee::orderBy('full_name')->get(['id', 'full_name', 'nik']) as $e)
                    <option value="{{ $e->id }}" @selected(old('employee_id', $trip->employee_id ?? null) == $e->id)>{{ $e->full_name }} — {{ $e->nik }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="col-md-6">
        <label class="form-label">Paket Tarif</label>
        <select name="rate_id" class="form-select @error('rate_id') is-invalid @enderror" required>
            <option value="">-- Pilih --</option>
            @foreach ($rates as $r)
                <option value="{{ $r->id }}" @selected(old('rate_id', $trip->rate_id ?? null) == $r->id)>
                    {{ $r->name }} (Saku {{ number_format($r->daily_pocket, 0, ',', '.') }}/hari, Makan {{ number_format($r->daily_meal, 0, ',', '.') }}/hari, Trans {{ number_format($r->daily_transport, 0, ',', '.') }}/hari)
                </option>
            @endforeach
        </select>
        @error('rate_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">Mulai</label>
        <input type="date" name="start_date" value="{{ old('start_date', optional($trip->start_date ?? null)->format('Y-m-d')) }}" class="form-control" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Sampai</label>
        <input type="date" name="end_date" value="{{ old('end_date', optional($trip->end_date ?? null)->format('Y-m-d')) }}" class="form-control" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Tujuan</label>
        <input name="destination" value="{{ old('destination', $trip->destination ?? '') }}" class="form-control" required maxlength="120">
    </div>

    <div class="col-md-6">
        <label class="form-label">Keperluan (opsional)</label>
        <input name="purpose" value="{{ old('purpose', $trip->purpose ?? '') }}" class="form-control" maxlength="200">
    </div>
    <div class="col-md-3 d-flex align-items-center">
        <div class="form-check mt-4">
            <input class="form-check-input" type="checkbox" name="use_office_vehicle" value="1" id="uov" @checked(old('use_office_vehicle', $trip->use_office_vehicle ?? false))>
            <label class="form-check-label" for="uov">Pakai kendaraan kantor (tanpa transport)</label>
        </div>
    </div>

    <div class="col-md-3">
        <label class="form-label">Malam Hotel</label>
        <input type="number" name="hotel_nights" min="0" value="{{ old('hotel_nights', $trip->hotel_nights ?? 0) }}" class="form-control">
    </div>
    <div class="col-md-3">
        <label class="form-label">Total Hotel (aktual)</label>
        <input type="number" step="0.01" name="hotel_amount" min="0" value="{{ old('hotel_amount', $trip->hotel_amount ?? 0) }}" class="form-control">
        <div class="form-text">Kosongkan jika pakai plafon tarif.</div>
    </div>

    <div class="col-md-6">
        <label class="form-label">Lampiran (opsional)</label>
        <input type="file" name="attachment" class="form-control">
        @isset($trip->attachment_path)
            <div class="small mt-1"><a target="_blank" href="{{ asset('storage/' . $trip->attachment_path) }}">Lihat lampiran</a></div>
        @endisset
    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route('trips.index') }}" class="btn btn-light">Batal</a>
</div>
