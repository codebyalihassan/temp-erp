<?php

namespace App;

use App\Models\Location;
use Illuminate\Database\Eloquent\Model;

use OwenIt\Auditing\Contracts\Auditable;

class XmlMachine extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function location(){
        return $this->hasOne(Location::class,'id','location_id');

    }

}
