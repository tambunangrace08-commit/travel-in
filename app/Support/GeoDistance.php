<?php

namespace App\Support;

class GeoDistance
{
    private const EARTH_RADIUS_KM = 6371;

    public static function kilometers(float $latitude1, float $longitude1, float $latitude2, float $longitude2): float
    {
        $latitudeDelta = deg2rad($latitude2 - $latitude1);
        $longitudeDelta = deg2rad($longitude2 - $longitude1);
        $latitude1 = deg2rad($latitude1);
        $latitude2 = deg2rad($latitude2);

        $haversine = sin($latitudeDelta / 2) ** 2
            + cos($latitude1) * cos($latitude2) * sin($longitudeDelta / 2) ** 2;

        return 2 * self::EARTH_RADIUS_KM * asin(min(1, sqrt($haversine)));
    }
}
