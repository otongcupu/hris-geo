@extends('layouts.adminlte')
@section('title', 'Tambah City')
@section('page-title', 'Tambah City')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('cities.store') }}" method="POST">
                @include('cities._form', ['city' => $city])
            </form>
        </div>
    </div>
@endsection
