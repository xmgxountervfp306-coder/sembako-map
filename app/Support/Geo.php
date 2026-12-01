<?php

namespace App\Support;

class Geo
{
    /** Jarak garis lurus (rumus Haversine) dalam kilometer. */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return round(2 * 6371 * asin(min(1, sqrt($a))), 2);
    }

    /** Tautan rute Google Maps dari titik asal ke tujuan. */
    public static function routeUrl(float $fromLat, float $fromLng, float $toLat, float $toLng): string
    {
        return 'https://www.google.com/maps/dir/?api=1&origin='.$fromLat.','.$fromLng
            .'&destination='.$toLat.','.$toLng.'&travelmode=driving';
    }
}
