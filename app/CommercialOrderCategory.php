<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class CommercialOrderCategory extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;



    public function detail()
    {
        return $this->hasMany(CommercialOrderProduct::class, 'category', 'name');
    }
}
