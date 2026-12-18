<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappApiMessage extends Model
{
    use HasFactory;
    public function general_gatepass()
    {
        return $this->hasOne(GeneralGatePass::class,'id','object_id');
    }
}
