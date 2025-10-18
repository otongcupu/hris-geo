@extends('layouts.adminlte')
@section('title', 'Edit Work Shift')
@section('page-title', 'Edit Work Shift')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('work-shifts.update', $ws) }}" method="POST">
                @method('PUT')
                @include('work_shifts._form', ['ws' => $ws])
            </form>
        </div>
    </div>
@endsection
