<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class XmlPlan extends Model
{
    public function plan()
    {
        return $this->hasOne(XmlPlan::class,'id','plan_id');
    }

}
