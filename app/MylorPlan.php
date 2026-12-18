<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class MylorPlan extends Model implements Auditable
{

    use \OwenIt\Auditing\Auditable;

    protected $guarded = [];

    public function getPlanRefAttribute()
    {
        $queryId = $this->query_id;
        $projectNo = 1;
        $tier = $this->tier;
        $machine = $this->machine_name->name;
        foreach($this->main_query->order_Detail as $key => $detail){
            if($detail->id == $this->query_detail_id){
                $projectNo = $key+1;
                break;
            }
        }
        return $queryId . '_P' . $projectNo . '_T' . $tier . '_' . $machine;
    }
    public function machine_name()
    {
        return $this->belongsTo('App\XmlMachine', 'machine', 'id');
    }
    public function layouts()
    {
        return $this->hasMany('App\MylorPlanLayout', 'plan_id')->with('layout_details');
    }
    public function details()
    {
        return $this->hasone('App\Models\UsCustomerOrderLatestDetails', 'id', 'query_detail_id');
    }

    public function main_query()
    {
        return $this->hasone('App\Models\UsCustomerOrderLastest', 'id', 'query_id');
    }

}
