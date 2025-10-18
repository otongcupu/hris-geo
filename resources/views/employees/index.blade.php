@extends('layouts.adminlte')
@section('title', 'Employees')
@section('page-title', 'Employees')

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
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama/NIK...">
                <button class="btn btn-outline-primary"><i class="fas fa-search"></i></button>
            </form>
            <a href="{{ route('employees.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Tambah
            </a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:60px">#</th>
                            <th>Foto</th>
                            <th>NIK</th>
                            <th>Nama</th>
                            <th>Divisi</th>
                            <th>Jabatan</th>
                            <th>Shift</th>
                            <th>Status</th>
                            <th style="width:160px" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $i => $e)
                            <tr>
                                <td>{{ $items->firstItem() + $i }}</td>
                                <td>
                                    @if ($e->photo_path)
                                        <img src="{{ asset('storage/' . $e->photo_path) }}" class="rounded" style="width:36px;height:36px;object-fit:cover">
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td><code>{{ $e->nik }}</code></td>
                                <td>{{ $e->full_name }}</td>
                                <td>{{ $e->division?->name }}</td>
                                <td>{{ $e->position }}</td>
                                <td>{{ $e->workShift?->name }}</td>
                                <td>
                                    @if ($e->employment_status === 'active')
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Resign</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-info" href="{{ route('employees.show', $e) }}">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                    <a href="{{ route('employees.edit', $e) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <form action="{{ route('employees.destroy', $e) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus/nonaktifkan employee ini?')">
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
            {{ $items->links() }}
        </div>
    </div>
@endsection
