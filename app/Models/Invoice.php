<?php

namespace App\Models;

use App\PaymentTerm;
use App\Bank;
use App\CommercialOrder;
use App\InvoiceDiscount;
use App\Pdf;
use App\Services\Odoo\AccountMoveService;
use App\Services\Zoho\ZohoInvoiceService;
use App\Tag;
use App\UpsShipmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable;

class Invoice extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    use HasFactory;

    protected $guarded = [];

    protected $appends = ['inv_ref'];

    protected $casts = [
        'superseded_at' => 'datetime',
    ];


    public function getinvRefAttribute()
    {
        return sprintf('%04d', $this->id) . date('-Y-m', strtotime($this->date));
    }
    
    public function getShortRefAttribute()
    {
        return sprintf('%04d', $this->id) . date('-n-y', strtotime($this->date));
    }
    public function querytag()
    {
        return $this->belongsTo(Tag::class, 'tags', 'id');
    }
    public function sinalitequerymain()
    {
        return $this->hasOne(CommercialOrder::class, 'id', 'po_num');
    }
    public function bank()
    {
        return $this->belongsTo(Bank::class, 'banks');
    }

    public function getTimeCalculateAttribute()
    {
//        $obj = new \App\Traits\MyClass();
//        $finishes = $obj->time_calculate($this);
//        return $finishes;
    }

    public function estimate()
    {
        return $this->belongsTo(UsEstimateInvoice::class, 'estimate_id');
    }

    public function estimate_detail()
    {
        return $this->hasMany(InvoiceDetail::class, 'invoice_id', 'id')->with('pdf_main');
    }

    public function commercialInvoiceEstimateDetails()
    {
        return $this->hasMany(InvoiceDetail::class, 'invoice_id', 'id');
    }

    public static function commercialInvoiceRelationMap(): array
    {
        $customerColumns = [
            'id', 'company_id', 'sale_representative', 'name', 'company_name', 'address', 'city', 'state',
            'zipcode', 'street', 'phone_no', 'currency_id', 'country_id', 'terms'
        ];
        $companyColumns = [
            'id', 'domain', 'logo', 'usa_member_logo', 'bbb_member_logo', 'phone_no', 'direct_no', 'email', 'website',
        ];
        $shipToColumns = [
            'id', 'name', 'company_name', 'address', 'city', 'state', 'zipcode', 'street', 'phone_no',
        ];
        $detailColumns = [
            'id', 'invoice_id', 'heading', 'detail', 'air', 'occean', 'unit_quantity', 'unit_price',
            'line_total', 'shipping', 'flat_ship', 'air_shipment_price', 'occean_shipment_price','ocean_time','air_time','query_detail_id',
        ];
        $bankColumns = [
            'id', 'name', 'account_title', 'account_number', 'routing_number_ach',
            'routing_number_wire', 'address', 'company_id',
        ];
        $currencyColumns = ['id', 'symbol'];
        $paymentTermColumns = ['id', 'name', 'customer_display_name'];
        $childInvoiceColumns = ['id', 'p_id', 'customer_id', 'status'];

        $customerWith = function ($query) use ($customerColumns, $companyColumns, $currencyColumns, $paymentTermColumns) {
            $query->select($customerColumns)
                ->with([
                    'currency' => fn ($q) => $q->select($currencyColumns),
                    'company' => fn ($q) => $q->select($companyColumns),
                    'paymentTerm' => fn ($q) => $q->select($paymentTermColumns),
                ]);
        };

        $detailsWith = fn ($query) => $query->select($detailColumns);

        return [
            'paymentTerm' => fn ($q) => $q->select($paymentTermColumns),
            'customer' => $customerWith,
            'customer_ship_to' => fn ($query) => $query->select($shipToColumns),
            'bank' => fn ($query) => $query->select($bankColumns),
            'commercialInvoiceEstimateDetails' => $detailsWith,
            'children' => function ($query) use ($childInvoiceColumns, $customerWith, $detailsWith) {
                $query->select($childInvoiceColumns)
                    ->where('status', 2)
                    ->with([
                        'commercialInvoiceEstimateDetails' => $detailsWith,
                        'customer' => $customerWith,
                    ]);
            },
        ];
    }

    public function scopeWithCommercialInvoiceRelations(Builder $query): Builder
    {
        return $query->with(static::commercialInvoiceRelationMap());
    }

    public static function prepareForCommercialInvoicePdf(self $invoice): self
    {
        $invoice->loadMissing(static::commercialInvoiceRelationMap());
        $invoice->setRelation('estimate_detail', $invoice->commercialInvoiceEstimateDetails);
        foreach ($invoice->children as $child) {
            $child->setRelation('estimate_detail', $child->commercialInvoiceEstimateDetails);
        }

        return $invoice;
    }

    public function customer()
    {
        return $this->hasOne(Customer::class, 'id', 'customer_id')->withoutGlobalScope('is_dispute');
    }

    public function paymentTerm()
    {
        return $this->belongsTo(PaymentTerm::class, 'payment_term_id');
    }

    public function sale_person_name()
    {
        return $this->belongsTo(User::class, 'sale_rep')->withoutGlobalScope(ActiveScope::class);
    }
    public function shipmentService()
    {
        return $this->belongsTo(UpsShipmentService::class);
    }

    public function customer_ship_to()
    {
//        if ($this->ship_to) {
        return $this->belongsTo(CustomerShipTo::class, 'ship_to');
//        } else {
//            return $this->hasOne(CustomerShipTo::class, 'customer_id', 'customer_id');
//        }
    }

    public function querymain()
    {
        return $this->hasOne(UsCustomerOrderLastest::class, 'id', 'po_num')->with('order_Detail');
    }

    public function rfq()
    {
        return $this->hasOne(UsCustomerOrderLastest::class, 'id', 'po_num');
    }

    public function customer_payment_status_detail()
    {
        return $this->hasMany(UsCustomerAccountPaymentStatusDetail::class, 'invoice_id', 'id')->orderBy('created_at', 'desc');
    }

    public function customer_payment_status_detail_count()
    {
        return $this->hasMany(UsCustomerAccountPaymentStatusDetail::class, 'invoice_id', 'id');
    }

    public function paymentChases()
    {
        return $this->hasMany(InvoicePaymentChase::class, 'invoice_id');
    }

    public function activePaymentChase()
    {
        return $this->hasOne(InvoicePaymentChase::class, 'invoice_id')->whereIn('status', [
            InvoicePaymentChase::STATUS_OPEN,
            InvoicePaymentChase::STATUS_PROMISE_HOLD,
            InvoicePaymentChase::STATUS_ESCALATED,
        ]);
    }

    public function invoiceDetail()
    {
        return $this->hasMany(InvoiceDetail::class, 'invoice_id', 'id');
    }

    public function pdfs()
    {
        return $this->hasMany(Pdf::class, 'invoice_id');
    }


    public function ordersIds()
    {
        return $this->invoiceDetail()->join('us_customer_order', 'invoice_details.id', '=', 'us_customer_order.invoice_detail_id')
            ->selectRaw("GROUP_CONCAT(CONCAT('<span class=\"orders-list\" >', us_customer_order.id, '</span>') SEPARATOR ', ') as orders");
    }

    public function orders()
    {
        return $this->hasMany(UsCustomerOrder::class, 'inv_no');
    }

    public function approvedOrders()
    {
        return $this->hasMany(UsCustomerOrder::class, 'inv_no')->where('new_status', 3);
    }

    public function getWorkOrderAttribute()
    {
        $total = count($this->estimate_detail);
        $x = 0;
        foreach ($this->estimate_detail as $detail) {
            if (@$detail->pdf_main->status == 1) {
                $x++;
            }
        }
        return "$x/$total";
    }

    public function getPaymentAttribute()
    {
        $result = "not";
        if (isset($this->customer_payment_status_detail[0])) {
            $payment_status = $this->customer_payment_status_detail;
            if (in_array($payment_status[0]->payment_status, [1, 2])) {
                $result = "fully";
                if ($payment_status[0]->payment_status == 1 && $this->total != $payment_status->sum('amount')) {
                    $result = "partially";
                }
            }
        }
        return $result;
    }


    public function changing_required()
    {
        return $this->hasMany(ChangingInvoice::class, 'invoice_id', 'id');
    }

    public function all_changing()
    {
        return $this->hasOne(ChangingInvoice::class, 'invoice_id', 'id');
    }

    public function children()
    {
        return $this->hasMany(Invoice::class, 'p_id')->where('status',2);
    }

    public function parent()
    {
        return $this->belongsTo(Invoice::class, 'p_id');
    }

    public function invoiceDiscounts()
    {
        return $this->hasMany(InvoiceDiscount::class, 'invoice_id');
    }

    public function invoiceAdjustments()
    {
        return $this->hasMany(\App\InvoiceAdjustment::class, 'invoice_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $invoice) {
            if (!empty($invoice->payment_term_id) || empty($invoice->customer_id)) {
                return;
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('invoices', 'payment_term_id')) {
                return;
            }
            $invoice->payment_term_id = Customer::where('id', $invoice->customer_id)->value('terms');
        });

        static::saved(function ($invoice) {
            try {
                if ($invoice->wasChanged('payment_status') && (int) $invoice->payment_status === 2) {
                    app(\App\Services\PaymentChaseService::class)->closeIfPaid($invoice->id);
                }
            } catch (\Throwable $e) {
                \Log::error('Payment chase auto-close failed: ' . $e->getMessage());
            }
        });

        static::updated(function ($modal) {
            $changes = $modal->getDirty();
            if(array_key_exists("status", $changes) && $modal->status == 1 && $modal->odoo_id != null && $modal->odoo_status != 2 && $modal->customer->odoo_id && isDomainLive()){
                $data = ['x_studio_erp_status'=> 'Cancelled'];
                try {
                    $odooAccountMoveService = new AccountMoveService();
                    $response = $odooAccountMoveService->update($modal->odoo_id,$data);
                    if (!array_key_exists("result", $response)) {
                        $message = $response["error"];
                    }else{
                        $message = null;
                    }
                } catch (\Exception $e) {
                    $message = $e->getMessage();
                }
                if($message && is_string($message)){
                    \Log::info("Error Updating Invoice Status In Odoo: ".$modal->id." - ".$message);
                }
            }
            if (!array_key_exists("sync", $changes)) {
                if ($modal->sync == 1) {
                    \Log::info("updating sync");
                    DB::table("invoices")->where("id", $modal->id)->update(["sync" => 0]);
                }
            }
        });
    }

//    protected static function boot()
//    {
//        parent::boot();
//
//        static::updated(function ($model) {
//            \Log::info("updateing invoice  ");
////            $changes = $model->getChanges();
////            \Log::info("updateing invoice  ".$model->id);
////            if (!array_key_exists("sync", $changes)) {
////                \Log::info("updateing invoice  ".$model->id);
////                ddWithUserId(43, $model,"bcbc");
////            }
//
//        });
//    }

    public function getAllFlagsAttribute()
    {
        $flags = "";
        foreach ($this->estimate_detail as $key => $detail) {
            $project = $key + 1;
            if ($detail->expected_country != "") {
                $json = json_decode($detail->json);
                $expected_country = $json->type == 1 ? str_replace("pakistan","china",$detail->expected_country) : $detail->expected_country;
                $flags .= "P$project: <img style='width: 20px;height: 14px' src='/images/$expected_country.png'> <br>";
            }
        }
//        ddWithUserId(43,$flags);
        return $flags;
    }
    public function getMainRfqQueryAttribute()
    {
        if($this->id>50000){
            $order_taking=$this->querymain;
            unset($order_taking->order_Detail);
        }else{
            $order_taking=json_decode($this->json);
        }


        return $order_taking;
    }
}
