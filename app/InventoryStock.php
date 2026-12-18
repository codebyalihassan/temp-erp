<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class InventoryStock extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $table = 'inventory_stock';

    protected $fillable = [
        'mold_id',
        'on_hand_quantity',
        'reserved_quantity',
        'available_quantity'
    ];

    public function mold()
    {
        return $this->belongsTo(Mold::class, 'mold_id');
    }
}
