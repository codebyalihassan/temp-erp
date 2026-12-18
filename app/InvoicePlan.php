<?php

namespace App;

use App\Models\UsCustomerOrderLastest;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class InvoicePlan extends Model
{

    protected $guarded = [];
    public function layouts()
    {
        return $this->hasMany(InvoiceLayout::class, 'project_id', 'id')->with('placedObjects');
    }
    public function xml_machine()
    {
        return $this->hasOne(XmlMachine::class, 'id', 'machine_id');
    }
    public function plan()
    {
        return $this->hasOne(InvoicePlan::class, 'id', 'plan_id');
    }
    public function quote()
    {
        return $this->belongsTo(UsCustomerOrderLastest::class, 'query_id')->with("order_Detail");
    }
}
