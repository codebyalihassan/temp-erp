<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class InvoicePlacedObject extends Model
{

    protected $guarded = [];

    public function xmlLayout()
    {
        return $this->belongsTo(InvoiceLayout::class, "xml_layout_id");
    }
    public function sku()
    {
        return $this->belongsTo(OrderSkuName::class, "ComponentName","ComponentName");
    }
}
