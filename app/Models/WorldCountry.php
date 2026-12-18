<?php

namespace App\Models;

use App\WorldState;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class WorldCountry extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use HasFactory;

    protected $table = 'world_countries';

    protected $casts = [
        'timezones' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
    ];


    /**
     * Map countries-states-cities style payload into this model.
     * Dataset "name" is stored in legacy column `country`.
     */
    public static function attributesFromDataset(array $row): array
    {
        $timezones = $row['timezones'] ?? null;
        if (is_string($timezones)) {
            $decoded = json_decode($timezones, true);
            $timezones = json_last_error() === JSON_ERROR_NONE ? $decoded : $timezones;
        }

        return [
            'country' => $row['name'] ?? ($row['country'] ?? null),
            'iso2' => $row['iso2'] ?? null,
            'iso3' => $row['iso3'] ?? null,
            'phonecode' => isset($row['phonecode']) ? (string) $row['phonecode'] : null,
            'capital' => $row['capital'] ?? null,
            'currency' => $row['currency'] ?? null,
            'native' => $row['native'] ?? null,
            'region' => $row['region'] ?? null,
            'subregion' => $row['subregion'] ?? null,
            'timezones' => $timezones,
            'latitude' => isset($row['latitude']) && $row['latitude'] !== '' ? (float) $row['latitude'] : null,
            'longitude' => isset($row['longitude']) && $row['longitude'] !== '' ? (float) $row['longitude'] : null,
            'emoji' => $row['emoji'] ?? null,
        ];
    }

    public function states(): HasMany
    {
        return $this->hasMany(WorldState::class, 'country_id', 'id');
    }

    public function cities(): HasMany
    {
        return $this->hasMany(WorldCity::class, 'country_id', 'id');
    }
}
