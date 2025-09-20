@extends('layouts.adminlte')
@section('title', 'Tambah Work Shift')
@section('page-title', 'Tambah Work Shift')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('work-shifts.store') }}" method="POST">
                @include('work_shifts._form', ['ws' => $ws])
            </form>
        </div>
    </div>
@endsection
