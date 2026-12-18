<?php

namespace App;

use App\Models\UsCustomerOrderLatestDetails;
use Illuminate\Database\Eloquent\Model;

class XmlPlacedObject extends Model
{
    protected $guarded = [];
    protected $appends = ["total_sheets_used","total_sheets_waste","total_sheets"];

    public function xmlLayout()
    {
        return $this->belongsTo(XmlLayout::class, "xml_layout_id");
    }
    public function sku()
    {
        return $this->belongsTo(SkuName::class, "ComponentName","ComponentName");
    }
    public function query_detail()
    {
        return $this->belongsTo(UsCustomerOrderLatestDetails::class, "order_no","order_no")->with("all_finishing_name","sku_all");
    }

    public function getTotalSheetsUsedAttribute()
    {
        $sheets = $this->xmlLayout->Copies;
        $percent = $this->AreaUsage / 100;
        return $sheets * $percent;
    }

    public function getTotalSheetsWasteAttribute()
    {
        $sheets = $this->xmlLayout->WastageCopies;
        $percent = $this->AreaUsage / 100;
        return $sheets * $percent;
    }

    public function getTotalSheetsAttribute()
    {
        return (int)($this->total_sheets_used + $this->total_sheets_waste);
    }

}
