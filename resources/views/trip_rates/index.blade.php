@extends('layouts.adminlte')
@section('title', 'Trip Rates')
@section('page-title', 'Trip Rates')

@section('content')
    @if (session('ok'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('ok') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-end">
            <form method="get" class="d-flex gap-2">
                <input type="text" name="q" value="{{ $q ?? '' }}" class="form-control" placeholder="Cari nama paket...">
                <button class="btn btn-outline-primary"><i class="fas fa-search me-1"></i> Cari</button>
            </form>
            <a href="{{ route('trip-rates.create') }}" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Tambah Paket</a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:60px">#</th>
                            <th>Nama Paket</th>
                            <th>Uang Saku/Hari</th>
                            <th>Uang Makan/Hari</th>
                            <th>Transport/Hari</th>
                            <th>Plafon Hotel/Malam</th>
                            <th>Aktif</th>
                            <th style="width:140px" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $i => $r)
                            <tr>
                                <td>{{ $items->firstItem() + $i }}</td>
                                <td>{{ $r->name }}</td>
                                <td>Rp {{ number_format($r->daily_pocket, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format($r->daily_meal, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format($r->daily_transport, 0, ',', '.') }}</td>
                                <td>{{ $r->hotel_cap ? 'Rp ' . number_format($r->hotel_cap, 0, ',', '.') : '—' }}</td>
                                <td>{!! $r->is_active ? '<span class="badge bg-success">Ya</span>' : '<span class="badge bg-secondary">Tidak</span>' !!}</td>
                                <td class="text-end">
                                    <a href="{{ route('trip-rates.edit', $r) }}" class="btn btn-sm btn-warning"><i class="fas fa-pen"></i></a>
                                    <form action="{{ route('trip-rates.destroy', $r) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus paket ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4">Belum ada data.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            {{ $items->links() }}
        </div>
    </div>
@endsection
