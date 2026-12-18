<?php

namespace App\Models;

use App\AdminSetting;
use App\Audit;
use App\CommercialOrderCategory;
use App\CommercialOrderDetail;
use App\FinishingOption;
use App\Pdf;
use App\QueryDetailFinishing;
use App\SkuName;
use App\UpsShipmentService;
use App\XmlLayout;
use App\XmlPlacedObject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class QuoteVersion extends Model
{
    protected $table = 'quote_versions';


    protected $appends = [
        'finishes_data',
        'extra_finishes_data'
    ];
    protected $guarded = [];

    public function getFinishesDataAttribute()
    {
        return getFinishesFromQueryDetail($this);
    }

    public function getExtraFinishesDataAttribute()
    {
        return getExtraFinishesFromQueryDetail($this);
    }
    
    public function material()
    {
        return $this->belongsTo(UsOrderMaterial::class,'board_id');
    }
    public function product()
    {
        return $this->belongsTo(UsCustomerOrderImg::class, 'image');
    }
    
    public function category()
    {
        return $this->belongsTo(FileType::class, 'type','type');
    }

    
    public function shipmentService()
    {
        return $this->belongsTo(UpsShipmentService::class, 'ups_service');
    }
    public function queryDetail()
    {
        return $this->belongsTo(UsCustomerOrderLatestDetails::class, 'query_detail_id');
    }
    public function query_main()
    {
        return $this->belongsTo(UsCustomerOrderLastest::class, 'us_customer_order_id');
    }


}
