<?php

namespace App\Models;

use App\UpsShipmentService;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;
use DB;
use Illuminate\Support\Facades\File;

class UsCustomerOrderDetails extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function job_process()
    {
        return $this->hasMany(UsCusOrderDetailJobProcesses::class, 'us_cus_order_detail_id', 'id')->with('job_processName');
    }

    public function board()
    {
        return $this->belongsTo(LamitechBoard::class);
    }

    public function material()
    {
        return $this->belongsTo(UsOrderMaterial::class, 'board_id');
    }

    public function pattern()
    {
        return $this->belongsTo(LamitechPattern::class);
    }

    public function usOrderdelImg()
    {
        return $this->hasOne(UsCustomerOrderImg::class, 'id', 'image');
    }

    public function invoice_detail()
    {
        return $this->hasOne(InvoiceDetail::class, 'id', 'invoice_detail_id');
    }

    public function shipmentService()
    {
        return $this->belongsTo(UpsShipmentService::class, 'ups_service');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order_detail) {
            $latestOrderDetails = DB::table('invoice_details')
                ->where('id', $order_detail->invoice_detail_id)
                ->first();
            $order_detail->order_no = $latestOrderDetails->order_no;

        });
    }


    //
}
