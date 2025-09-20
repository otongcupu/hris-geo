<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessTrip extends Model
{
    protected $fillable = [
        'employee_id',
        'rate_id',
        'start_date',
        'end_date',
        'destination',
        'purpose',
        'use_office_vehicle',
        'hotel_nights',
        'hotel_amount',
        'days',
        'amount_pocket',
        'amount_meal',
        'amount_transport',
        'amount_hotel',
        'amount_total',
        'status',
        'approver_id',
        'approved_at',
        'attachment_path',
        'created_by'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'use_office_vehicle' => 'boolean',
        'hotel_nights' => 'integer',
        'amount_pocket' => 'decimal:2',
        'amount_meal' => 'decimal:2',
        'amount_transport' => 'decimal:2',
        'amount_hotel' => 'decimal:2',
        'amount_total' => 'decimal:2',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
    public function rate()
    {
        return $this->belongsTo(BusinessTripRate::class, 'rate_id');
    }
    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
