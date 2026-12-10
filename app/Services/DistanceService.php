<?php

namespace App\Services;

class DistanceService
{
    public function haversine(float $latitude1, float $longitude1, float $latitude2, float $longitude2): float
    {
        $earthRadiusKm = 6371.0;
        $latitudeDelta = deg2rad($latitude2 - $latitude1);
        $longitudeDelta = deg2rad($longitude2 - $longitude1);
        $latitude1 = deg2rad($latitude1);
        $latitude2 = deg2rad($latitude2);

        $a = sin($latitudeDelta / 2) ** 2
            + cos($latitude1) * cos($latitude2) * sin($longitudeDelta / 2) ** 2;
        $a = max(0.0, min(1.0, $a));
        $centralAngle = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $centralAngle;
    }
}
