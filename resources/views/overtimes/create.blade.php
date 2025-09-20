@extends('layouts.adminlte')
@section('title', 'Ajukan Lembur')
@section('page-title', 'Ajukan Lembur')

@section('content')
    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="post" action="{{ route('overtimes.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Mulai</label>
                            <input type="datetime-local" name="start_at" class="form-control @error('start_at') is-invalid @enderror" value="{{ old('start_at') }}" required>
                            @error('start_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Selesai</label>
                            <input type="datetime-local" name="end_at" class="form-control @error('end_at') is-invalid @enderror" value="{{ old('end_at') }}" required>
                            @error('end_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Alasan (opsional)</label>
                            <input type="text" name="reason" class="form-control @error('reason') is-invalid @enderror" value="{{ old('reason') }}" placeholder="Deskripsi singkat…">
                            @error('reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex gap-2">
                            <a href="{{ route('overtimes.index') }}" class="btn btn-outline-secondary">
                                <i class="fa-solid fa-arrow-left me-1"></i> Kembali
                            </a>
                            <button class="btn btn-primary">
                                <i class="fa-solid fa-paper-plane me-1"></i> Kirim Pengajuan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="small text-muted mt-2">
                * Untuk versi awal, lembur harus berada pada tanggal yang sama.
                * Hari kerja ×1.5, libur/weekend/holiday ×2. Hanya <strong>approved</strong> yang dihitung payroll (periode 16–15).
            </div>
        </div>
    </div>
@endsection
