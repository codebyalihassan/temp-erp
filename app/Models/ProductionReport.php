<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class ProductionReport extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $table='production_reports';

    protected $fillable=[
        'job_card_id','total_sheet_lemination','sheet_counter','a_sheet','b_sheet','waste_drip'
    ];
    public function jobcard(){
        return $this->hasOne('App\JobCard','id','job_card_id');
    }
}
