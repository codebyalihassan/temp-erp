<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class Representative extends Model implements Auditable

{
    use \OwenIt\Auditing\Auditable;

    protected $table='crm_representatives';
    public function users(){
       return $this->hasOne(User::class,'id','user_id');
    }

    public function user(){
        return $this->belongsTo(User::class,'user_id');
    }
//
//    public static function where(string $string, string $string1)
//    {
//    }
}
