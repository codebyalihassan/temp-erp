<?php

namespace App;

use App\Models\WorldCity;
use App\Models\WorldCountry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorldState extends Model
{
    protected $table = 'world_states';

    public function country(): BelongsTo
    {
        return $this->belongsTo(WorldCountry::class, 'country_id', 'id');
    }

    public function cities(): HasMany
    {
        return $this->hasMany(WorldCity::class, 'state_id', 'id');
    }
}
