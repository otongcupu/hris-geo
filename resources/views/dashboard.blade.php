@extends('layouts.adminlte')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    <div class="card">
        <div class="card-body">
            Selamat datang, {{ auth()->user()->employee?->full_name ?? 'Administrator' }}.
        </div>
    </div>
@endsection
