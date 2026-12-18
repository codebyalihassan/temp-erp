<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Product extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function invitems()
    {

        return $this->belongsToMany('App\Models\InvItem', 'product_invitem', 'product_id', 'invitem_id');
    }
    public function proinv()
    {

        return $this->hasMany(ProductInvitem::class , 'product_id');
    }
}
