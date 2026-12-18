<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class GeneralGatePass extends Model implements Auditable

{
    use \OwenIt\Auditing\Auditable;

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
//
//    public function factory(){
//        return $this->belongsTo(Factory::class,'factory_id','id');
//    }


    public function detail()
    {
        return $this->hasMany(GeneralGatePassesDetail::class, 'general_gate_passes_id', 'id');
    }

//
//    public function whatChatMessage(){
//        return $this->hasMany(WhatsappApiMessage::class,'object_id','id')->where('object_type','general_gatepass');
//    }
}
