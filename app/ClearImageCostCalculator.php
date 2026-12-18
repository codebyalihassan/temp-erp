<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class ClearImageCostCalculator extends Model
{
    public function board()
    {
        return $this->hasOne(ClearImageBoard::class,'id','board_id');
    }    public function machine()
    {
        return $this->hasOne(Machine::class,'id','machine_name');
    }

}
