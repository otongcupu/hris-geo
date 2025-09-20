@extends('layouts.adminlte')
@section('title', 'Tambah Work Group')
@section('page-title', 'Tambah Work Group')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('work-groups.store') }}" method="POST">
                @include('work_groups._form', ['wg' => $wg, 'selectedDays' => $selectedDays])
            </form>
        </div>
    </div>
@endsection
