<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Location;

class GeoService
{
    public function resolveAllowedLocation(Employee $emp, float $lat, float $lng): ?Location
    {
        $candidates = collect([$emp->defaultLocation])->merge($emp->allowedLocations ?? []);
        foreach ($candidates as $loc) {
            if (!$loc) continue;
            if ($this->distanceMeters($lat, $lng, (float)$loc->lat, (float)$loc->lng) <= (float)$loc->radius_meters) {
                return $loc;
            }
        }
        return null;
    }

    public function distanceMeters($lat1, $lon1, $lat2, $lon2): float
    {
        $R = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return 2 * $R * asin(min(1, sqrt($a)));
    }
}
