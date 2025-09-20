<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessTripRate extends Model
{
    protected $fillable = [
        'name',
        'daily_pocket',
        'daily_meal',
        'daily_transport',
        'hotel_cap',
        'is_active'
    ];

    protected $casts = [
        'daily_pocket' => 'decimal:2',
        'daily_meal'   => 'decimal:2',
        'daily_transport' => 'decimal:2',
        'hotel_cap'    => 'decimal:2',
        'is_active'    => 'boolean',
    ];
}
