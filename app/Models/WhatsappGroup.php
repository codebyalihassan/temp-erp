<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class WhatsappGroup extends Model
{
    public function groupDetails()
    {
        return $this->hasMany(WhatsappGroupDetail::class,'group_id','id')->with('number')->whereHas('number',function ($query){
            $query->where('is_active',1);
        });
    }

}
