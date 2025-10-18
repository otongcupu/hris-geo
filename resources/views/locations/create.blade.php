@extends('layouts.adminlte')
@section('title', 'Tambah Location')
@section('page-title', 'Tambah Location')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('locations.store') }}" method="POST">
                @include('locations._form', ['location' => $location, 'cities' => $cities])
            </form>
        </div>
    </div>
@endsection
