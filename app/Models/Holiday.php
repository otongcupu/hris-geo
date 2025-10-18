<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = ['date', 'name', 'type'];
    protected $casts = ['date' => 'date'];

    // Label ramah untuk type
    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'HB' ? 'Hari Besar Nasional' : 'Hari Libur';
    }
}
