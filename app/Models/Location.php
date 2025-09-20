<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $fillable = ['code', 'name', 'city_id', 'lat', 'lng', 'radius_meters'];

    public function city()
    {
        return $this->belongsTo(\App\Models\City::class);
    }

    public function setCodeAttribute($v)
    {
        $this->attributes['code'] = strtoupper(trim($v));
    }
}
