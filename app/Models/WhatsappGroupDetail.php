<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class WhatsappGroupDetail extends Model
{
    public function number()
    {
        return $this->hasOne(WhatsapiNumber::class,'id','contact_id')->where('is_active','1');
    }
}
