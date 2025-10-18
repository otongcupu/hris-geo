@extends('layouts.adminlte')
@section('title', 'Edit Employee')
@section('page-title', 'Edit Employee')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('employees.update', $emp) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('employees._form', ['emp' => $emp, 'divisions' => $divisions, 'cities' => $cities, 'locations' => $locations, 'workGroups' => $workGroups, 'workShifts' => $workShifts])
            </form>
        </div>
    </div>
@endsection
