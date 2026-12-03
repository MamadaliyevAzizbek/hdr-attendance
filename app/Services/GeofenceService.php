<?php

namespace App\Services;

use App\Models\AppSetting;

class GeofenceService
{
    /**
     * @return array{ok: bool, message?: string, distance_m?: float, radius_m?: int}
     */
    public function check(?float $latitude, ?float $longitude): array
    {
        $settings = AppSetting::current();

        if (! $settings->geofence_enabled) {
            return ['ok' => true];
        }

        if (! $settings->hasGeofenceCenter()) {
            return [
                'ok' => false,
                'message' => 'Lokatsiya cheklovi yoqilgan, lekin markaz belgilanmagan. Sozlamalarni tekshiring.',
            ];
        }

        if ($latitude === null || $longitude === null) {
            return [
                'ok' => false,
                'message' => 'Joylashuv aniqlanmadi. GPS ruxsatini yoqing va qayta urinib ko‘ring.',
            ];
        }

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return [
                'ok' => false,
                'message' => 'Joylashuv ma’lumoti noto‘g‘ri.',
            ];
        }

        $distance = $this->distanceMeters(
            (float) $settings->geofence_latitude,
            (float) $settings->geofence_longitude,
            $latitude,
            $longitude
        );

        $radius = max(1, (int) $settings->geofence_radius_meters);

        if ($distance > $radius) {
            return [
                'ok' => false,
                'message' => 'Siz belgilangan joydan tashqaridasiz (masofa: '.round($distance).' m, ruxsat: '.$radius.' m).',
                'distance_m' => $distance,
                'radius_m' => $radius,
            ];
        }

        return [
            'ok' => true,
            'distance_m' => $distance,
            'radius_m' => $radius,
        ];
    }

    public function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $φ1 = deg2rad($lat1);
        $φ2 = deg2rad($lat2);
        $Δφ = deg2rad($lat2 - $lat1);
        $Δλ = deg2rad($lon2 - $lon1);

        $a = sin($Δφ / 2) ** 2
            + cos($φ1) * cos($φ2) * sin($Δλ / 2) ** 2;

        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }
}
