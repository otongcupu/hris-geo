@extends('layouts.adminlte')
@section('title', 'Buat Adjustment')
@section('page-title', 'Buat Adjustment')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('adjustments.store') }}" method="POST" enctype="multipart/form-data">
                @include('adjustments._form', ['employees' => $employees])
            </form>
        </div>
    </div>
@endsection
