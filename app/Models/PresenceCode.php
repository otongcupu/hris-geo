<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PresenceCode extends Model
{
    protected $fillable = ['code', 'label', 'badge_color', 'is_payable'];
    public $timestamps = true;

    // helper kecil
    public function getBadgeClassAttribute(): string
    {
        return match ($this->badge_color) {
            'red'    => 'bg-danger',
            'green'  => 'bg-success',
            'yellow' => 'bg-warning text-dark',
            'white'  => 'bg-light text-dark',
            default  => 'bg-secondary',
        };
    }
}
