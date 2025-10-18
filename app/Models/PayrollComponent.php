<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollComponent extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'default_show_on_slip',
        'default_is_calculated',
        'sort_order'
    ];

    public function items()
    {
        return $this->hasMany(PayslipItem::class, 'component_id');
    }
}
