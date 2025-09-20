@extends('layouts.adminlte')
@section('title', 'Buat Periode Payroll')
@section('page-title', 'Buat Periode Payroll')

@section('content')
    <div class="card">
        <div class="card-body">
            <form action="{{ route('payroll.periods.store') }}" method="POST">@csrf
                <div class="row g-3">
                    <div class="col-md-3"><label class="form-label">Label</label>
                        <input name="label" class="form-control" value="{{ $label }}" required>
                    </div>
                    <div class="col-md-3"><label class="form-label">Start</label>
                        <input type="date" name="start_date" class="form-control" value="{{ $start->toDateString() }}" required>
                    </div>
                    <div class="col-md-3"><label class="form-label">End</label>
                        <input type="date" name="end_date" class="form-control" value="{{ $end->toDateString() }}" required>
                    </div>
                    <div class="col-md-3"><label class="form-label">Pay Date</label>
                        <input type="date" name="pay_date" class="form-control" value="{{ $pay->toDateString() }}">
                    </div>
                </div>
                <div class="mt-3"><button class="btn btn-primary">Generate</button></div>
            </form>
        </div>
    </div>
@endsection
