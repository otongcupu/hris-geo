@extends('layouts.adminlte')
@section('title', 'Tambah Trip Rate')
@section('page-title', 'Tambah Trip Rate')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('trip-rates.store') }}" method="POST">
                @include('trip_rates._form', ['rate' => new \App\Models\BusinessTripRate()])
            </form>
        </div>
    </div>
@endsection
