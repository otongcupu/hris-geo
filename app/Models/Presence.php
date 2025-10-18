<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Presence extends Model
{
    // Kolom yang dapat diisi mass-assignment
    protected $fillable = [
        'employee_id',
        'date',
        'check_in_at',
        'check_in_photo',
        'check_in_lat',
        'check_in_lng',
        'check_in_location_id',
        'check_out_at',
        'check_out_photo',
        'check_out_lat',
        'check_out_lng',
        'check_out_location_id',
        'status_code_id',
        'remarks',
    ];

    // Casting tanggal & datetime
    protected $casts = [
        'date'         => 'date',
        'check_in_at'  => 'datetime',
        'check_out_at' => 'datetime',
        'check_in_lat' => 'float',
        'check_in_lng' => 'float',
        'check_out_lat' => 'float',
        'check_out_lng' => 'float',
    ];

    // ===== Relasi =====
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function status()
    {
        return $this->belongsTo(PresenceCode::class, 'status_code_id');
    }

    public function inLocation()
    {
        return $this->belongsTo(Location::class, 'check_in_location_id');
    }

    public function outLocation()
    {
        return $this->belongsTo(Location::class, 'check_out_location_id');
    }
}
