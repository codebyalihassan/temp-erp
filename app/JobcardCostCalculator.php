<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class JobcardCostCalculator extends Model
{
    public function board()
    {
        return $this->hasOne(BiotechBasePrice::class,'id','board_id');
    }   public function pattern()
    {
        return $this->hasOne(BiotechBasePrice::class,'id','pattern_id');
    }

}
