<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OvertimeRequest extends Model
{
    protected $table = 'overtime_requests';

    protected $fillable = [
        'employee_id',
        'start_at',
        'end_at',
        'day_type',        // 'normal' | 'holiday'
        'multiplier',      // 1.50 | 2.00
        'hours',           // total jam aktual
        'payable_hours',   // jam dibayar = hours * multiplier
        'reason',
        'status',          // pending | approved | rejected
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'start_at'      => 'datetime',
        'end_at'        => 'datetime',
        'approved_at'   => 'datetime',
        'multiplier'    => 'decimal:2',
        'hours'         => 'decimal:2',
        'payable_hours' => 'decimal:2',
    ];

    // Relasi
    public function employee()
    {
        return $this->belongsTo(\App\Models\Employee::class);
    }

    public function approver()
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }

    // Scopes
    public function scopeApproved($q)
    {
        return $q->where('status', 'approved');
    }

    public function scopeForPeriod($q, $start, $end)
    {
        return $q->whereBetween('start_at', [$start, $end]);
    }
}
