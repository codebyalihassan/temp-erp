<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class InvoiceLayout extends Model
{

    protected $guarded = [];

    public function placedObjects()
    {
        return $this->hasMany(InvoicePlacedObject::class, "xml_layout_id");
    }
    public function main_project()
    {
        return $this->hasOne(InvoicePlan::class, 'id', 'project_id');
    }

    // public function getImageAttribute($image)
    // {
    //     return url("storage")."/".$image;
    // }


    public function getImageAttribute($image)
    {
        $staticImpUrl = ImpUrl::orderBy('sort_order', 'asc')->first()->name;
        $imageurl = str_replace(
            'Layouts/',
            $staticImpUrl . '/dynamic_xml/OUTPUT/',
            $image
        );


        return url('/image-proxy?url=' . urlencode($imageurl));
    }
}
