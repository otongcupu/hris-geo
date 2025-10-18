@extends('layouts.adminlte')
@section('title', 'Locations')
@section('page-title', 'Locations')

@section('content')
    @if (session('ok'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('ok') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <form class="d-flex gap-2" method="get">
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari code/nama/kota/provinsi...">
                <button class="btn btn-outline-primary"><i class="fas fa-search"></i></button>
            </form>
            <a href="{{ route('locations.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Tambah
            </a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:60px">#</th>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Kota</th>
                            <th>Lat</th>
                            <th>Lng</th>
                            <th>Radius (m)</th>
                            <th style="width:140px" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($locations as $i => $loc)
                            <tr>
                                <td>{{ $locations->firstItem() + $i }}</td>
                                <td><code>{{ $loc->code }}</code></td>
                                <td>{{ $loc->name }}</td>
                                <td>{{ $loc->city?->name }}, {{ $loc->city?->province }}</td>
                                <td>{{ number_format($loc->lat, 6) }}</td>
                                <td>{{ number_format($loc->lng, 6) }}</td>
                                <td>{{ $loc->radius_meters }}</td>
                                <td class="text-end">
                                    <a href="{{ route('locations.edit', $loc) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <form action="{{ route('locations.destroy', $loc) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus lokasi ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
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
            {{ $locations->links() }}
        </div>
    </div>
@endsection
