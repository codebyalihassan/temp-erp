<?php

namespace App\Models;

use App\WorldState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorldCity extends Model
{
    protected $table = 'world_cities';

    public function country(): BelongsTo
    {
        return $this->belongsTo(WorldCountry::class, 'country_id', 'id');
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(WorldState::class, 'state_id', 'id');
    }
}
