<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class QueryAttribute extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function queryAttributeOptions()
    {
        return $this->hasMany(QueryAttributeOption::class,'query_attribute_id','id')->with('optionDetail');
    }
}
