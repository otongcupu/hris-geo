@extends('layouts.adminlte')
@section('title', 'Edit City')
@section('page-title', 'Edit City')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('cities.update', $city) }}" method="POST">
                @method('PUT')
                @include('cities._form', ['city' => $city])
            </form>
        </div>
    </div>
@endsection
