@extends('layouts.adminlte')
@section('title', 'Ajukan Cuti')
@section('page-title', 'Ajukan Cuti')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('leaves.store') }}" method="POST" enctype="multipart/form-data">
                @include('leaves._form', ['lr' => new \App\Models\LeaveRequest()])
                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary">Kirim Pengajuan</button>
                    <a href="{{ route('leaves.index') }}" class="btn btn-light">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
