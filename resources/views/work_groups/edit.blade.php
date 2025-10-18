@extends('layouts.adminlte')
@section('title', 'Edit Work Group')
@section('page-title', 'Edit Work Group')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('work-groups.update', $wg) }}" method="POST">
                @method('PUT')
                @include('work_groups._form', ['wg' => $wg, 'selectedDays' => $selectedDays])
            </form>
        </div>
    </div>
@endsection
