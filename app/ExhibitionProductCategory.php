<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class ExhibitionProductCategory extends Model
{
    public function ex_product(){
        return $this->hasMany(ExhibitionProduct::class,'category_id','id');
    }
}
