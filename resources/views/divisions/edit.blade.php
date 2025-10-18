@extends('layouts.adminlte')
@section('title', 'Edit Division')
@section('page-title', 'Edit Division')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('divisions.update', $division) }}" method="POST">
                @method('PUT')
                @include('divisions._form', ['division' => $division])
            </form>
        </div>
    </div>
@endsection
