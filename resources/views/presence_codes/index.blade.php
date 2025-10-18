@extends('layouts.adminlte')
@section('title', 'Presence Codes')
@section('page-title', 'Presence Codes')

@section('content')
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <form class="d-flex gap-2" method="get">
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari code/label...">
                <button class="btn btn-outline-primary"><i class="fas fa-search"></i></button>
            </form>
            <span class="text-muted small">Read-only (diseed dari sistem)</span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:60px">#</th>
                            <th>Kode</th>
                            <th>Label</th>
                            <th>Badge</th>
                            <th>Payable?</th>
                            <th>Dibuat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $i => $pc)
                            <tr>
                                <td>{{ $items->firstItem() + $i }}</td>
                                <td><code>{{ $pc->code }}</code></td>
                                <td>{{ $pc->label }}</td>
                                <td>
                                    <span class="badge {{ $pc->badge_class }}">{{ $pc->badge_color }}</span>
                                </td>
                                <td>
                                    @if ($pc->is_payable)
                                        <span class="badge bg-success">Ya</span>
                                    @else
                                        <span class="badge bg-danger">Tidak</span>
                                    @endif
                                </td>
                                <td>{{ $pc->created_at?->format('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4">Belum ada data (jalankan seeder).</td>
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
