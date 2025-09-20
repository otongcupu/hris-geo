@extends('layouts.adminlte')
@section('title', 'Work Groups')
@section('page-title', 'Work Groups')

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
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama work group...">
                <button class="btn btn-outline-primary"><i class="fas fa-search"></i></button>
            </form>
            <a href="{{ route('work-groups.create') }}" class="btn btn-primary">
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
                            <th>Hari Kerja</th>
                            <th style="width:140px" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $labels = [
                                1 => 'Sen',
                                2 => 'Sel',
                                4 => 'Rab',
                                8 => 'Kam',
                                16 => 'Jum',
                                32 => 'Sab',
                                64 => 'Min',
                            ];
                        @endphp
                        @forelse($items as $i => $wg)
                            @php
                                $bits = \App\Models\WorkGroup::decodeDays((int) $wg->work_days_mask);
                            @endphp
                            <tr>
                                <td>{{ $items->firstItem() + $i }}</td>
                                <td>{{ $wg->name }}</td>
                                <td>
                                    @foreach ($bits as $b)
                                        <span class="badge bg-primary me-1">{{ $labels[$b] }}</span>
                                    @endforeach
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('work-groups.edit', $wg) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <form action="{{ route('work-groups.destroy', $wg) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus work group ini?')">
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
            {{ $items->links() }}
        </div>
    </div>
@endsection
