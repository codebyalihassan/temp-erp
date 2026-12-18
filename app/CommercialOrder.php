<?php

namespace App;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class CommercialOrder extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $appends = ['order_ref'];
    public function getOrderRefAttribute()
    {
        return "C".sprintf('%04d',$this->id).date('-Y-m', strtotime($this->date));
    }
    public function customer(){
        return $this->belongsTo('App\Models\Customer');
    }
    public function order_Detail(){
        return $this->hasMany('App\CommercialOrderDetail','commercial_order_id','id')->with('subcategory');
    }
    //
    public function sale_represent(){
        return $this->hasOne('App\Models\User','id','sale_represent_id');
    }

    public function invoices(){
        return $this->hasMany('App\Models\Invoice','po_num')->where("invoice_type",1);
    }

    public function main_invoices(){
        return $this->hasMany('App\Models\Invoice','po_num')->where("invoice_type",1);
    }

    public function activeInvoices(){
        return $this->hasMany('App\Models\Invoice','po_num')->where("invoice_type",1)->whereNull("delete_status");
    }

    public function project(){
        return $this->belongsTo('App\Project','project_id');
    }

    public function activeEstimates()
    {
        return $this->hasMany('App\Models\UsEstimateInvoice', 'po_num')->where("invoice_type", 1)
            ->where("status","!=",1);
    }


}
