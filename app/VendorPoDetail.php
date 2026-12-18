<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class VendorPoDetail extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function product()
    {

        return $this->hasOne(VendorProduct::class ,'id', 'item_id');
    }
}
