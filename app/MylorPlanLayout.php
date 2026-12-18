<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


use OwenIt\Auditing\Contracts\Auditable;

class MylorPlanLayout extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'plan_id',
        'job_no',
        'query_id',
        'click',
        'running_meter',
        'sqm',
        'impression',
        'waste',
        'skus',
        'no_of_ups',
        'total_ups_on_click',
        'total_running_meter',
    ];

    public function layout_details()
    {
        return $this->hasMany('App\MylorPlanLayoutDetail');
    }
}
