<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class DieBoard extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable, SoftDeletes;

    protected $fillable = [
        'name',
        'image',
        'sheet_length',
        'sheet_width',
        'status',
        'country_id',
        'facility_id',
    ];

    public function dieProducts()
    {
        return $this->hasMany(DieProduct::class, 'die_board_id');
    }
}
