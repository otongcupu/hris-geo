@extends('layouts.adminlte')
@section('title', 'Ubah Pengajuan Cuti')
@section('page-title', 'Ubah Pengajuan Cuti')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('leaves.update', $lr) }}" method="POST" enctype="multipart/form-data">
                @method('PUT')
                @include('leaves._form', ['lr' => $lr])
                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary">Simpan</button>
                    <a href="{{ route('leaves.index') }}" class="btn btn-light">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
