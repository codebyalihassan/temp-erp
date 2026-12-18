<?php

namespace App\Models;

use App\CountrySource;
use App\Pdf;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;
use App\UpsShipmentService;
use App\Models\Customer;
use App\Models\UsCustomerOrderImg;
use App\Models\UsOrderMaterial;
use App\Models\InvoiceDetail;
use App\Models\CustomerShipTo;
use App\Models\UsCustomerOrderLatestDetails;

class JobOrder extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
    public function product()
    {
        return $this->belongsTo(UsCustomerOrderImg::class,'product_id');
    }
    public function material()
    {
        return $this->belongsTo(UsOrderMaterial::class,'material_id');
    }
    public function cadPdf()
    {
        return $this->belongsTo(Pdf::class,'cad_pdf_id');
    }
    public function invoiceDetail()
    {
        return $this->belongsTo(InvoiceDetail::class,'invoice_detail_id');
    }
    public function shipmentService()
    {
        return $this->belongsTo(UpsShipmentService::class,'ups_shipment_service_id');
    }
    public function country()
    {
        return $this->belongsTo(CountrySource::class,'country');
    }
    public function queryDetail()
    {
        return $this->belongsTo(UsCustomerOrderLatestDetails::class,'order_no','order_no');
    }
    public function shippingAddress()
    {
        return $this->belongsTo(CustomerShipTo::class,'shipping_id');
    }
    public function rePrintOrder()
    {
        return $this->belongsTo(JobOrder::class,'reprint_order_id','id');
    }
    public function approveBy()
    {
        return $this->belongsTo(User::class,'approve_by');
    }
}
