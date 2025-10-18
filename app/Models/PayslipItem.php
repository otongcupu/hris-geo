<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayslipItem extends Model
{
    protected $fillable = ['payslip_id', 'component_id', 'amount', 'show_on_slip', 'is_calculated'];

    protected $casts = [
        'amount' => 'decimal:2',
        'show_on_slip' => 'boolean',
        'is_calculated' => 'boolean',
    ];

    public function payslip()
    {
        return $this->belongsTo(Payslip::class);
    }
    public function component()
    {
        return $this->belongsTo(PayrollComponent::class, 'component_id');
    }
}
