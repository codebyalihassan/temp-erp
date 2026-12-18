<?php

namespace App;

use App\Models\User;
use App\Models\UsOrderPackingList;
use Illuminate\Database\Eloquent\Model;


use OwenIt\Auditing\Contracts\Auditable;

class Log extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    public function name(){
        return $this->hasOne(User::class,'id','user_id');
    }

}
