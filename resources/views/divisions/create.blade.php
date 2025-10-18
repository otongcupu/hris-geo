@extends('layouts.adminlte')
@section('title', 'Tambah Division')
@section('page-title', 'Tambah Division')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('divisions.store') }}" method="POST">
                @include('divisions._form', ['division' => $division])
            </form>
        </div>
    </div>
@endsection
