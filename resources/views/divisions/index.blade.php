@extends('layouts.adminlte')
@section('title', 'Divisions')
@section('page-title', 'Divisions')

@section('content')
    @if (session('ok'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('ok') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <form class="d-flex gap-2" method="get">
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama division...">
                <button class="btn btn-outline-primary"><i class="fas fa-search"></i></button>
            </form>
            <a href="{{ route('divisions.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Tambah
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:60px">#</th>
                            <th>Nama</th>
                            <th style="width:180px">Dibuat</th>
                            <th style="width:140px" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($divisions as $i => $d)
                            <tr>
                                <td>{{ $divisions->firstItem() + $i }}</td>
                                <td>{{ $d->name }}</td>
                                <td>{{ $d->created_at?->format('d M Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('divisions.edit', $d) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <form action="{{ route('divisions.destroy', $d) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus division ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4">Belum ada data.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            {{ $divisions->links() }}
        </div>
    </div>
@endsection
