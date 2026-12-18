<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsCusOrderDetailJobProcesses extends Model
{
    public function job_processName(){
        return $this->hasOne(BasePrice::class,'id','job_process');
    }
    //
}
