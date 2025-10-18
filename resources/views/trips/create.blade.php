@extends('layouts.adminlte')
@section('title', isset($trip) ? 'Ubah Trip' : 'Ajukan Trip')
@section('page-title', isset($trip) ? 'Ubah Trip' : 'Ajukan Trip')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ isset($trip) ? route('trips.update', $trip) : route('trips.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @isset($trip)
                    @method('PUT')
                @endisset
                @include('trips._form', ['rates' => $rates, 'trip' => $trip ?? new \App\Models\BusinessTrip()])
            </form>
        </div>
    </div>
@endsection
