<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


use OwenIt\Auditing\Contracts\Auditable;

class MylorPlanLayoutDetail extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'mylor_plan_layout_id',
        'sku_id',
        'sku_name',
        'ComponentName',
        'qty',
        'query_id',
    ];
}
