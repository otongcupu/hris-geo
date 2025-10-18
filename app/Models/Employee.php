<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nik',
        'full_name',
        'dob',
        'gender',
        'division_id',
        'position',
        'city_id',
        'default_location_id',
        'work_group_id',
        'work_shift_id',
        'hire_date',
        'fire_date',
        'employment_status',
        'photo_path',
    ];

    protected $casts = [
        'dob'         => 'date',
        'hire_date'   => 'date',
        'fire_date'   => 'date',
    ];

    // Relasi
    public function user()
    {
        return $this->hasOne(User::class);
    }
    public function division()
    {
        return $this->belongsTo(Division::class);
    }
    public function city()
    {
        return $this->belongsTo(City::class);
    }
    public function defaultLocation()
    {
        return $this->belongsTo(Location::class, 'default_location_id');
    }
    public function location()
    {
        return $this->belongsTo(Location::class);
    }
    public function workGroup()
    {
        return $this->belongsTo(WorkGroup::class);
    }
    public function workShift()
    {
        return $this->belongsTo(WorkShift::class);
    }
    public function presences()
    {
        return $this->hasMany(Presence::class);
    }
    public function leaveRequests()
    {
        // pastikan tabel leave_requests memiliki kolom employee_id (bigint unsigned)
        return $this->hasMany(LeaveRequest::class, 'employee_id');
    }

    // Multi lokasi (opsional, sesuai desain kita sebelumnya)
    public function allowedLocations()
    {
        return $this->belongsToMany(Location::class, 'employee_location_overrides')->withTimestamps();
    }

    // Scope
    public function scopeActive($q)
    {
        return $q->where('employment_status', 'active');
    }
}
