<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkShift extends Model
{
    protected $fillable = ['name', 'start_time', 'end_time'];

    // Label ringkas untuk dropdown dsb (opsional)
    public function getLabelAttribute(): string
    {
        return "{$this->name} ({$this->start_time}–{$this->end_time})";
    }
}
