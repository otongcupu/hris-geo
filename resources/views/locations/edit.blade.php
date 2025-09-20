@extends('layouts.adminlte')
@section('title', 'Edit Location')
@section('page-title', 'Edit Location')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('locations.update', $location) }}" method="POST">
                @method('PUT')
                @include('locations._form', ['location' => $location, 'cities' => $cities])
            </form>
        </div>
    </div>
@endsection
