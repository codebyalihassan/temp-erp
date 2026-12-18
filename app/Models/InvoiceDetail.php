<?php

namespace App\Models;

use App\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable;

class InvoiceDetail extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use HasFactory;

    protected $appends = ['finishes'];
    public function invoice_main(){
        return $this->belongsTo(Invoice::class,'invoice_id','id');
    }
    public function pdf_main(){
        return $this->hasOne(Pdf::class,'id','pdf_id');
    }
    public function order(){
        return $this->hasOne(UsCustomerOrder::class,'invoice_detail_id','id');
    }
    public function query_detail(){
        return $this->belongsTo(UsCustomerOrderLatestDetails::class, 'query_detail_id');
    }

    /** Legacy match by order_no (kept for older invoice lines without query_detail_id). */
    public function query_detail_by_order_no(){
        return $this->hasOne(UsCustomerOrderLatestDetails::class, 'order_no', 'order_no');
    }
    public function approvedQuoteVersion(){
        return $this->hasOne(QuoteVersion::class,'query_detail_id','query_detail_id')->orderBy("id", "desc");
    }

    public function getFinishesAttribute()
    {
        $finishes = [];
        $json = json_decode($this->json);
        if(is_object($json) && property_exists($json, 'printing_option_check') && property_exists($json, 'product_data')) {
            $printingOptions = json_decode($json->printing_option_check);
            $productData = get_object_vars(json_decode($json->product_data));
            foreach ($printingOptions as $printingOption) {
                foreach ($productData as $productDataKey => $pr_data) {
                    $pr_data = get_object_vars($pr_data);
                    foreach ($pr_data as $pr_data_key => $pr_data_val) {
                        if ($printingOption == $pr_data_key) {
                            $finishes[ucfirst($productDataKey)] = ["id"=>$printingOption,"name"=>$pr_data_val];;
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

        static::creating(function ($invoice_detail) {
            $latestOrderDetails = DB::table('us_customer_order_latest_details')
                ->where('id', $invoice_detail->query_detail_id)
                ->first();
            if(@$latestOrderDetails){

            $invoice_detail->order_no = $latestOrderDetails->order_no;
                }

        });
    }


    public function newQuery($excludeDeleted = true)
    {
        return parent::newQuery($excludeDeleted)->active();
    }


    public function scopeActive(Builder $builder): void
    {
        $builder->where('status', 1);
    }
    public function getMainRfqQueryDetailAttribute()
    {
        $order_detail = null;
        $invoiceMain = $this->invoice_main;

        if ($invoiceMain && (int) $invoiceMain->id > maxInvIdForJson()) {
            $order_detail = $this->query_detail ?: $this->query_detail_by_order_no;
        }

        if (!$order_detail) {
            $order_detail = json_decode($this->json ?? '');
        }

        if (!$order_detail) {
            return null;
        }

        $order_detail->qtyselect = $this->unit_quantity;

        return $order_detail;
    }


}
