@extends('layouts.adminlte')
@section('title', 'Ubah Trip Rate')
@section('page-title', 'Ubah Trip Rate')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('trip-rates.update', $rate) }}" method="POST">
                @method('PUT')
                @include('trip_rates._form', ['rate' => $rate])
            </form>
        </div>
    </div>
@endsection
