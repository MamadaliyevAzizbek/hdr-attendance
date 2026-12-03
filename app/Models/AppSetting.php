<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = [
        'geofence_enabled',
        'geofence_latitude',
        'geofence_longitude',
        'geofence_radius_meters',
    ];

    protected function casts(): array
    {
        return [
            'geofence_enabled' => 'boolean',
            'geofence_latitude' => 'float',
            'geofence_longitude' => 'float',
            'geofence_radius_meters' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'geofence_enabled' => false,
            'geofence_radius_meters' => 100,
        ]);
    }

    public function hasGeofenceCenter(): bool
    {
        return $this->geofence_latitude !== null && $this->geofence_longitude !== null;
    }
}
