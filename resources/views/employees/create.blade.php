@extends('layouts.adminlte')
@section('title', 'Tambah Employee')
@section('page-title', 'Tambah Employee')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('employees.store') }}" method="POST" enctype="multipart/form-data">
                @include('employees._form', ['emp' => $emp, 'divisions' => $divisions, 'cities' => $cities, 'locations' => $locations, 'workGroups' => $workGroups, 'workShifts' => $workShifts])
            </form>
        </div>
    </div>
@endsection
