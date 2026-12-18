<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Machine extends Model implements Auditable

{
    use \OwenIt\Auditing\Auditable;
//
//    public function factory(){
//        return $this->hasOne(Factory::class,'id','factory_id');
//    }
//
//    public function plate(){
//        return $this->hasOne(CtpItem::class,'machine_id','id');
//    }
    public function baseprice(){
        return $this->hasMany(BiotechBasePrice::class,'machine_name','id');
    }


}
