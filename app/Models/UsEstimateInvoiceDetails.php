<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Pdf;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable;

class UsEstimateInvoiceDetails extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $table = 'us_estimate_invoice_details';
    protected $appends = ['finishes'];

    use HasFactory;

    public function pdf_main()
    {
        return $this->hasOne(Pdf::class, 'id', 'pdf_id');
    }

    public function us_estimate_invoice()
    {
        return $this->belongsTo(UsEstimateInvoice::class, 'invoice_id', 'id');
    }

    public function query_detail()
    {
        return $this->belongsTo(UsCustomerOrderLatestDetails::class, 'query_detail_id');
    }

    public function usCustomerOrder()
    {
        return $this->hasOne(UsCustomerOrder::class, 'invoice_detail_id');
    }

    public function shippingAddress()
    {
        return $this->belongsTo(CustomerShipTo::class, 'ship_to');
    }

    public function getFinishesAttribute()
    {
        $finishes = [];
        $json = json_decode($this->json);
        if (property_exists($json, 'printing_option_check') && property_exists($json, 'product_data')) {
            $printingOptions = json_decode($json->printing_option_check);
            $productData = get_object_vars(json_decode($json->product_data));
            foreach ($printingOptions as $printingOption) {
                foreach ($productData as $productDataKey => $pr_data) {
                    $pr_data = get_object_vars($pr_data);
                    foreach ($pr_data as $pr_data_key => $pr_data_val) {
                        if ($printingOption == $pr_data_key) {
                            $finishes[ucfirst($productDataKey)] = ["id" => $printingOption, "name" => $pr_data_val];;
                        }
                    }
                }
            }
        }
        return $finishes;
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($estimate_detail) {
            $latestOrderDetails = DB::table('us_customer_order_latest_details')
                ->where('id', $estimate_detail->query_detail_id)
                ->first();
            if(@$latestOrderDetails){
                $estimate_detail->order_no = $latestOrderDetails->order_no;

            }



        });
    }
    public function getMainRfqQueryDetailAttribute(){

        if($this->us_estimate_invoice->id >50000){
            $order_detail=$this->query_detail;
        }else{
            $order_detail = json_decode($this->json);
        }
        $order_detail->qtyselect = $this->unit_quantity;
        return $order_detail;
    }


}
