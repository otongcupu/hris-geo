@extends('layouts.adminlte')
@section('title', 'Work Shifts')
@section('page-title', 'Work Shifts')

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
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama/jam...">
                <button class="btn btn-outline-primary"><i class="fas fa-search"></i></button>
            </form>
            <a href="{{ route('work-shifts.create') }}" class="btn btn-primary">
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
                            <th>Mulai</th>
                            <th>Selesai</th>
                            <th style="width:140px" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $i => $ws)
                            <tr>
                                <td>{{ $items->firstItem() + $i }}</td>
                                <td>{{ $ws->name }}</td>
                                <td>{{ \Illuminate\Support\Str::of($ws->start_time)->limit(5, '') }}</td>
                                <td>{{ \Illuminate\Support\Str::of($ws->end_time)->limit(5, '') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('work-shifts.edit', $ws) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <form action="{{ route('work-shifts.destroy', $ws) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus work shift ini?')">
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
