@extends('layouts.adminlte')
@section('title', 'Tambah Holiday')
@section('page-title', 'Tambah Holiday')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('holidays.store') }}" method="POST">
                @include('holidays._form', ['holiday' => $holiday])
            </form>
        </div>
    </div>
@endsection
