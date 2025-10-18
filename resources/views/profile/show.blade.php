@extends('layouts.adminlte')
@section('title', 'My Profile')
@section('page-title', 'Profil Karyawan')

@section('content')
    <div class="row g-3">
        {{-- KIRI: Foto + ringkasan cuti --}}
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="text-center mb-3">
                        {{-- <img src="{{ $avatarUrl }}" alt="Avatar" class="img-fluid rounded-circle shadow-sm" style="width: 132px; height:132px; object-fit:cover;"> --}}
                        <h5 class="mt-3 mb-0">{{ $emp->full_name ?? ($user->name ?? '—') }}</h5>
                        <div class="text-muted small">{{ $emp->nik ?? '—' }}</div>
                    </div>

                    <div class="row text-center g-2">
                        <div class="col-4">
                            <div class="p-2 bg-body-secondary rounded">
                                <div class="fw-semibold">Hak</div>
                                <div class="fs-4">{{ $entitlement }}</div>
                                <div class="small text-muted">hari / {{ now()->year }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 bg-body-secondary rounded">
                                <div class="fw-semibold">Terpakai</div>
                                <div class="fs-4">{{ $usedTotal }}</div>
                                <div class="small text-muted">approved + adj</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 bg-body-secondary rounded">
                                <div class="fw-semibold">Sisa</div>
                                <div class="fs-4">{{ $remaining }}</div>
                                <div class="small text-muted">hari</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 small text-muted">
                        Reset kuota tiap <strong>1 Januari</strong>. Periode saat ini: {{ now()->startOfYear()->format('d M Y') }} — {{ now()->endOfYear()->format('d M Y') }}.
                    </div>
                </div>
            </div>
        </div>

        {{-- KANAN: Tabs detail --}}
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header">
                    <ul class="nav nav-pills card-header-pills" id="profileTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tab-profile-tab" data-bs-toggle="pill" data-bs-target="#tab-profile" type="button" role="tab" aria-controls="tab-profile" aria-selected="true">
                                <i class="fa-solid fa-id-card-clip me-1"></i> Data Karyawan
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-leaves-tab" data-bs-toggle="pill" data-bs-target="#tab-leaves" type="button" role="tab" aria-controls="tab-leaves" aria-selected="false">
                                <i class="fa-solid fa-umbrella-beach me-1"></i> Riwayat Cuti
                            </button>
                        </li>
                        {{-- Siapkan tab berikutnya (hidden dulu) --}}
                        <li class="nav-item d-none" role="presentation">
                            <button class="nav-link" id="tab-family-tab" data-bs-toggle="pill" data-bs-target="#tab-family" type="button" role="tab" aria-controls="tab-family" aria-selected="false">
                                <i class="fa-solid fa-people-roof me-1"></i> Family
                            </button>
                        </li>
                        <li class="nav-item d-none" role="presentation">
                            <button class="nav-link" id="tab-edu-tab" data-bs-toggle="pill" data-bs-target="#tab-edu" type="button" role="tab" aria-controls="tab-edu" aria-selected="false">
                                <i class="fa-solid fa-graduation-cap me-1"></i> Education
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content" id="profileTabsContent">
                        {{-- TAB: Data Karyawan --}}
                        <div class="tab-pane fade show active" id="tab-profile" role="tabpanel" aria-labelledby="tab-profile-tab" tabindex="0">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <dl class="row mb-0">
                                        <dt class="col-5">NIK</dt>
                                        <dd class="col-7">{{ $emp->nik ?? '—' }}</dd>

                                        <dt class="col-5">Nama</dt>
                                        <dd class="col-7">{{ $emp->full_name ?? '—' }}</dd>

                                        <dt class="col-5">Jabatan</dt>
                                        <dd class="col-7">{{ $emp->position ?? '—' }}</dd>

                                        <dt class="col-5">Divisi</dt>
                                        <dd class="col-7">{{ optional($emp->division)->name ?? '—' }}</dd>

                                        <dt class="col-5">Lokasi</dt>
                                        <dd class="col-7">{{ optional($emp->defaultLocation)->name ?? '—' }}</dd>
                                    </dl>
                                </div>
                                <div class="col-md-6">
                                    <dl class="row mb-0">
                                        <dt class="col-5">Status</dt>
                                        <dd class="col-7">{{ ucfirst($emp->employment_status ?? '—') }}</dd>

                                        <dt class="col-5">Hire Date</dt>
                                        <dd class="col-7">{{ $emp->hire_date ? \Carbon\Carbon::parse($emp->hire_date)->format('d M Y') : '—' }}</dd>

                                        <dt class="col-5">Fire Date</dt>
                                        <dd class="col-7">{{ $emp->fire_date ? \Carbon\Carbon::parse($emp->fire_date)->format('d M Y') : '—' }}</dd>

                                        <dt class="col-5">Grading</dt>
                                        <dd class="col-7">{{ $emp->grading ?? '—' }}</dd>

                                        <dt class="col-5">Email</dt>
                                        <dd class="col-7">{{ $user->email ?? ($emp->email ?? '—') }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                        {{-- TAB: Riwayat Cuti (approved + adjustment CT) --}}
                        <div class="tab-pane fade" id="tab-leaves" role="tabpanel" aria-labelledby="tab-leaves-tab" tabindex="0">
                            @if ($history->isEmpty())
                                <div class="text-muted">Belum ada riwayat cuti tahun {{ now()->year }}.</div>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle">
                                        <thead>
                                            <tr>
                                                <th style="width: 220px;">Tanggal</th>
                                                <th>Jenis</th>
                                                <th class="text-end" style="width: 80px;">Hari</th>
                                                <th style="width: 120px;">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($history as $row)
                                                <tr>
                                                    <td>{{ $row['date'] }}</td>
                                                    <td>{{ $row['label'] }}</td>
                                                    <td class="text-end">{{ $row['days'] }}</td>
                                                    <td>
                                                        <span class="badge bg-success-subtle border border-success text-success">{{ $row['status'] }}</span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                        {{-- TAB: Family (hidden sementara) --}}
                        <div class="tab-pane fade" id="tab-family" role="tabpanel" aria-labelledby="tab-family-tab" tabindex="0">
                            <div class="text-muted">Coming soon.</div>
                        </div>

                        {{-- TAB: Education (hidden sementara) --}}
                        <div class="tab-pane fade" id="tab-edu" role="tabpanel" aria-labelledby="tab-edu-tab" tabindex="0">
                            <div class="text-muted">Coming soon.</div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
