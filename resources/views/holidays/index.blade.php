@extends('layouts.adminlte')
@section('title', 'Holidays')
@section('page-title', 'Holidays')

@section('content')
    @if (session('ok'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('ok') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <form class="d-flex flex-wrap gap-2 align-items-center" method="get">
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama / 2025 / 2025-12" style="max-width:220px">
                <select name="type" class="form-select" style="max-width:140px">
                    <option value="">Tipe: Semua</option>
                    <option value="HB" @selected($type === 'HB')>HB</option>
                    <option value="OF" @selected($type === 'OF')>OF</option>
                </select>
                <select name="year" class="form-select" style="max-width:120px">
                    <option value="">Tahun: Semua</option>
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-primary"><i class="fas fa-filter"></i></button>
                <a href="{{ route('holidays.index') }}" class="btn btn-outline-secondary">Reset</a>
            </form>

            <a href="{{ route('holidays.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Tambah
            </a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:60px">#</th>
                            <th>Tanggal</th>
                            <th>Nama</th>
                            <th>Tipe</th>
                            <th style="width:140px" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $i => $h)
                            <tr>
                                <td>{{ $items->firstItem() + $i }}</td>
                                <td>{{ $h->date?->format('d M Y') }}</td>
                                <td>{{ $h->name }}</td>
                                <td>
                                    <span class="badge bg-light text-dark">{{ $h->type }} — {{ $h->type_label }}</span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('holidays.edit', $h) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <form action="{{ route('holidays.destroy', $h) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus holiday ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4">Belum ada data.</td>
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
