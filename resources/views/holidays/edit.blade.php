@extends('layouts.adminlte')
@section('title', 'Edit Holiday')
@section('page-title', 'Edit Holiday')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('holidays.update', $holiday) }}" method="POST">
                @method('PUT')
                @include('holidays._form', ['holiday' => $holiday])
            </form>
        </div>
    </div>
@endsection
