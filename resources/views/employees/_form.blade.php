@csrf
@php
    // Normalisasi objek employee
    $employee = $employee ?? ($emp ?? null);

    // Kumpulkan id terpilih: old() jika ada, else dari relasi
    $selectedIds = collect(old('allowed_location_ids', $employee?->allowedLocations?->pluck('id')->all() ?? []))->map(fn($v) => (int) $v); // supaya aman perbandingan int
@endphp
<div class="row g-3">
    <div class="col-md-3">
        <label class="form-label">NIK</label>
        <input type="text" name="nik" value="{{ old('nik', $emp->nik) }}" class="form-control @error('nik') is-invalid @enderror" required maxlength="30">
        @error('nik')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-5">
        <label class="form-label">Nama Lengkap</label>
        <input type="text" name="full_name" value="{{ old('full_name', $emp->full_name) }}" class="form-control @error('full_name') is-invalid @enderror" required maxlength="100">
        @error('full_name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-2">
        <label class="form-label">Gender</label>
        <select name="gender" class="form-select @error('gender') is-invalid @enderror" required>
            <option value="">--</option>
            <option value="M" @selected(old('gender', $emp->gender) === 'M')>M</option>
            <option value="F" @selected(old('gender', $emp->gender) === 'F')>F</option>
        </select>
        @error('gender')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-2">
        <label class="form-label">Tanggal Lahir</label>
        <input type="date" name="dob" value="{{ old('dob', optional($emp->dob)->format('Y-m-d')) }}" class="form-control @error('dob') is-invalid @enderror" required>
        @error('dob')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label">Divisi</label>
        <select name="division_id" class="form-select @error('division_id') is-invalid @enderror" required>
            <option value="">-- Pilih Divisi --</option>
            @foreach ($divisions as $d)
                <option value="{{ $d->id }}" @selected(old('division_id', $emp->division_id) == $d->id)>{{ $d->name }}</option>
            @endforeach
        </select>
        @error('division_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Jabatan / Position</label>
        <input type="text" name="position" class="form-control @error('position') is-invalid @enderror" value="{{ old('position', $employee->position ?? '') }}" {{-- tambahkan required kalau ingin wajib --}}>
        @error('position')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Kota</label>
        <select name="city_id" class="form-select @error('city_id') is-invalid @enderror" required>
            <option value="">-- Pilih Kota --</option>
            @foreach ($cities as $c)
                <option value="{{ $c->id }}" @selected(old('city_id', $emp->city_id) == $c->id)>{{ $c->name }} — {{ $c->province }}</option>
            @endforeach
        </select>
        @error('city_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="row mt-3">
        <div class="col-md-6">
            <label class="form-label">Lokasi Default</label>
            <select name="default_location_id" class="form-select @error('default_location_id') is-invalid @enderror" required>
                <option value="">-- Pilih Lokasi --</option>
                @foreach ($locations as $l)
                    <option value="{{ $l->id }}" @selected(old('default_location_id', $emp->default_location_id) == $l->id)>{{ $l->code }} — {{ $l->name }}</option>
                @endforeach
            </select>
            @error('default_location_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label class="form-label">Multi Location?</label>
            <div class="form-check form-switch mt-1">
                <input class="form-check-input" type="checkbox" id="canMulti" name="can_multi_location" value="1" @checked(old('can_multi_location', $employee->can_multi_location ?? false))>
                <label class="form-check-label" for="canMulti">Izinkan presensi di lebih dari 1 lokasi</label>
            </div>
        </div>

        <div class="col-12 mt-3" id="allowedBox">
            <label class="form-label">Lokasi Tambahan (opsional)</label>
            <select name="allowed_location_ids[]" class="form-select" multiple size="6">
                @php
                    $selected = collect(old('allowed_location_ids', isset($employee) ? $employee->allowedLocations->pluck('id')->all() : []));
                @endphp
                @foreach ($locations as $l)
                    {{-- jangan tampilkan default di daftar tambahan (opsional) --}}
                    @continue(isset($employee) && $employee->default_location_id == $l->id)
                    <option value="{{ $l->id }}" @selected($selectedIds->contains($l->id))>
                        {{ $l->name }} ({{ $l->code }})
                    </option>
                @endforeach
            </select>
            <div class="form-text">Tahan CTRL/CMD untuk memilih lebih dari satu.</div>
        </div>
    </div>

    <div class="col-md-4">
        <label class="form-label">Work Group</label>
        <select name="work_group_id" class="form-select @error('work_group_id') is-invalid @enderror" required>
            <option value="">-- Pilih --</option>
            @foreach ($workGroups as $wg)
                <option value="{{ $wg->id }}" @selected(old('work_group_id', $emp->work_group_id) == $wg->id)>{{ $wg->name }}</option>
            @endforeach
        </select>
        @error('work_group_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Work Shift</label>
        <select name="work_shift_id" class="form-select @error('work_shift_id') is-invalid @enderror" required>
            <option value="">-- Pilih --</option>
            @foreach ($workShifts as $ws)
                <option value="{{ $ws->id }}" @selected(old('work_shift_id', $emp->work_shift_id) == $ws->id)>{{ $ws->name }} ({{ $ws->start_time }}–{{ $ws->end_time }})</option>
            @endforeach
        </select>
        @error('work_shift_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-2">
        <label class="form-label">Hire Date</label>
        <input type="date" name="hire_date" value="{{ old('hire_date', optional($emp->hire_date)->format('Y-m-d')) }}" class="form-control @error('hire_date') is-invalid @enderror" required>
        @error('hire_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-2">
        <label class="form-label">Resign Date</label>
        <input type="date" name="fire_date" value="{{ old('fire_date', optional($emp->fire_date)->format('Y-m-d')) }}" class="form-control @error('fire_date') is-invalid @enderror">
        @error('fire_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-2">
        <label class="form-label">Status</label>
        <select name="employment_status" class="form-select @error('employment_status') is-invalid @enderror" required>
            <option value="active" @selected(old('employment_status', $emp->employment_status) === 'active')>Active</option>
            <option value="resign" @selected(old('employment_status', $emp->employment_status) === 'resign')>Resign</option>
        </select>
        @error('employment_status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label">Foto (opsional)</label>
        <input type="file" name="photo" accept="image/*" class="form-control @error('photo') is-invalid @enderror">
        @error('photo')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        @if ($emp->photo_path)
            <div class="mt-2">
                <img src="{{ asset('storage/' . $emp->photo_path) }}" style="width:80px;height:80px;object-fit:cover" class="rounded">
            </div>
        @endif
    </div>

    <div class="col-12">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="create_login" id="create_login" value="1" @checked(old('create_login', true))>
            <label class="form-check-label" for="create_login">
                Buat/pertahankan akun login (username = NIK, password awal = DOB <code>ddmmyyyy</code>)
            </label>
        </div>

        @if ($emp->exists)
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="reset_password_to_dob" id="reset_pwd" value="1">
                <label class="form-check-label" for="reset_pwd">
                    Reset password user ke DOB (<code>ddmmyyyy</code>)
                </label>
            </div>
        @endif
    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route('employees.index') }}" class="btn btn-light">Batal</a>
</div>
