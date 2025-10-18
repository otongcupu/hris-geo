<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollPeriod extends Model
{
    protected $fillable = ['period_code', 'start_date', 'end_date', 'pay_date', 'status', 'created_at'];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'pay_date' => 'date'];
    public function payslips()
    {
        return $this->hasMany(Payslip::class, 'period_id');
    }
}
