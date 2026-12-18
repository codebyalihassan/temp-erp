<?php

namespace App\Models;

use App\Http\Controllers\OdooController;
use App\Http\Controllers\UsCustomers\UsCustomerOrderLatest;
use App\Pdf;
use App\Project;
use App\Referral;
use App\Services\Odoo\ResPartnerService;
use App\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Customer extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use SoftDeletes;

    protected $table = 'customers';

    protected $appends = ["complete_address"];
    protected $fillable = [];

// app/Models/Customer.php
    public function scopeAccessible($query)
    {
        if (auth()->user()->hasRole('admin')) {
            return $query; // admin can access all customers
        }

        $userId = auth()->id();
        $childUserIds = User::find($userId)->children->pluck('id')->toArray();
        $childUserIds[] = $userId;

        return $query->where(function ($q) use ($childUserIds,$userId) {
            $q->whereIn('sale_representative', $childUserIds)
                ->orWhere('bd_id', $userId);
        });
    }
    protected static function booted()
    {
        // Hide disputed customers from normal Customer queries.
        static::addGlobalScope('is_dispute', function (Builder $query) {
            $query->where('is_dispute', 0);
        });

        if (request()->getHost() === 'erp.colorwing.com') {
            static::addGlobalScope('company', function (Builder $query) {
                // sirf jab company_id middleware se set ho
                if (app()->bound('company_id') && !app()->runningInConsole()) {
                    $query->where('company_id', app('company_id'));
                }
            });
        }

        static::saved(function () {
            Cache::increment('filters-data:version');
        });

        static::deleted(function () {
            Cache::increment('filters-data:version');
        });
    }

    /**
     * Include disputed customers (bypass is_dispute global scope).
     */
    public function scopeWithDisputed($query)
    {
        return $query->withoutGlobalScope('is_dispute');
    }

    /**
     * Only disputed customers.
     */
    public function scopeOnlyDisputed($query)
    {
        return $query->withoutGlobalScope('is_dispute')->where('is_dispute', 1);
    }



    public function scopeUsCustomer($query)
    {
//        $query->where('type', 'usa');
    }

    
    public function getCompleteAddressAttribute()
    {
        $address = [];
        if(!empty($this->company_name)) {
            $address[] = $this->company_name;
        }
        if(!empty($this->address)) {
            $address[] = $this->address;
        }
        if(!empty($this->street)) {
            $address[] = $this->street;
        }
        if(!empty($this->city)) {
            $address[] = $this->city;
        }
        if(!empty($this->state)) {
            $address[] = $this->state;
        }
        if(!empty($this->zipcode)) {
            $address[] = $this->zipcode;
        }
        return implode(", ", $address);
    }

    public function customer_ship_to()
    {
        return $this->hasMany(CustomerShipTo::class, 'customer_id', 'id')->where('status_active', 1);
    }

    public function contact_all()
    {
        return $this->hasMany(Contact::class, 'customer_id', 'id');
    }

    public function contact_first()
    {
        return $this->hasOne(Contact::class, 'customer_id', 'id');
    }
    public function referral_name()
    {
        return $this->hasOne(Referral::class, 'id', 'referral_id');
    }

    public function currency()
    {
        return $this->hasOne(Currency::class, 'id', 'currency_id');
    }

    public function paymentTerm()
    {
        return $this->belongsTo(\App\PaymentTerm::class, 'terms');
    }

    public function company()
    {
        return $this->belongsTo(BusinessCompany::class, 'company_id');
    }

    public function clonedFrom()
    {
        return $this->belongsTo(self::class, 'cloned_from_customer_id');
    }

    public function print247Clone()
    {
        return $this->hasOne(self::class, 'cloned_from_customer_id');
    }

    public function representative_name()
    {
        return $this->hasOne(User::class, 'id', 'sale_representative');
    }

    public function bd_user()
    {
        return $this->hasOne(User::class, 'id', 'bd_id');
    }

    public function isBdUser($userId = null): bool
    {
        $userId = $userId ?? auth()->id();

        return $this->bd_id && (int) $this->bd_id === (int) $userId;
    }

    /**
     * BD may add/edit related records (RFQ, invoice, WO, etc.) when bd_edit=1.
     * Does NOT grant customer table add/edit — that stays sale representative only.
     */
    public function bdCanEdit($userId = null): bool
    {
        if (!$this->isBdUser($userId)) {
            return false;
        }
        if (bdOperationsBlockedAfterProduction($this)) {
            return false;
        }
        if (bdCanOperateBeforeProduction($this)) {
            return true;
        }

        return customerBdEditEnabled($this);
    }

    public function bdEditGrants()
    {
        return $this->hasMany(CustomerBdEditGrant::class, 'customer_id')->orderByDesc('id');
    }

    public function bdEditGrantedByUser()
    {
        return $this->hasOne(User::class, 'id', 'bd_edit_granted_by');
    }

    public function country()
    {
        return $this->hasOne(Country::class, 'id', 'country_id');
    }

    public function open_payments()
    {
        return $this->hasMany(PaymentTransaction::class, 'reference_id', 'id')->where('reference_type', 'customer')->where('invoice_no', null);
    }

    public function open_invoices()
    {
        return $this->hasMany(UsCustomerInvoice::class, 'customer_id', 'id')->where('status', 0)->where('inv_type', 'invoice');
    }

    public function open_close_payments()
    {
        return $this->hasMany(PaymentTransaction::class, 'reference_id', 'id')->where('reference_type', 'customer');
    }

    public function invoices_sum()
    {
        return $this->hasMany(UsCustomerInvoice::class, 'customer_id', 'id')->where('inv_type', 'invoice');
    }

    public function invoices()
    {
        return $this->hasMany(UsCustomerQuotation::class, 'customer_id', 'id');
    }

    public function packing_list()
    {
        return $this->hasMany(UsOrderPackingList::class, 'customer_id', 'id');
    }

    public function customer_order_all()
    {
        return $this->hasMany(UsCustomerOrder::class, 'customer_id', 'id')->with('order_takingDetail');
    }

    public function customer_order_latest()
    {
        return $this->hasMany(UsCustomerOrder::class, 'customer_id', 'id')->orderBy('id', 'desc');
    }

    public function customer_order()
    {
        return $this->hasMany(UsCustomerOrder::class, 'customer_id', 'id')->where('type', '1')->with('order_takingDetail');
    }

    public function customer_order2()
    {
        return $this->hasMany(UsCustomerOrder::class, 'customer_id', 'id')->where('type', '2')->with('order_takingDetail');
    }

    public function product()
    {
        return $this->hasMany(\App\CustomerProduct::class, 'customer_id', 'id')->orderBy('created_at', 'ASC');
    }

    public function quotes()
    {
        return $this->hasMany(UsCustomerOrderLastest::class)->whereIn("status_order",[4,5]);
    }

    public function dynamicStatus()
    {
        return $this->hasOne(Status::class, 'id', 'dynamic_status');
    }

    public function getNumberAttribute()
    {
        $phoneNumber = $this->phone_no;
        $cleanNumber = '1' . preg_replace('/[^0-9]/', '', $phoneNumber);
        return $cleanNumber;
    }


    public function invoices_new()
    {
        return $this->hasMany(Invoice::class, 'customer_id', 'id');
    }


    public function payments()
    {
        return $this->hasMany(UsCustomerAccountPaymentStatusDetail::class);
    }

    public function projects()
    {
        return $this->hasMany(Project::class, "customer_id", "zoho_ref_id");
    }

    public function CADs()
    {
        return $this->hasMany(Pdf::class, "customer_id")
            ->where("dieline_type",1)
            ->whereNotNull("product_type")
            ->whereNotNull("product")
//            ->where(function ($q){
//                $q->where("approve_duplicate", 2)->orWhere("approve_duplicate",null);
//            })
            ;
    }

    public function manualDesigns()
    {
        return $this->hasMany(Pdf::class, "customer_id")
            ->where("design_type","Design_Manual")
            ->whereNotNull("product_type")
            ->whereNotNull("product")
//            ->where(function ($q){
//                $q->where("approve_duplicate", 2)->orWhere("approve_duplicate",null);
//            })
            ;
    }


    public function lastInvoice()
    {
        return $this->hasOne(Invoice::class, 'customer_id', 'id')
            ->orderBy("id", "desc")
            ->where("status", 2)
            ->whereHas('customer_payment_status_detail')
            ->withSum('customer_payment_status_detail', 'amount');
//            ->with('customer_payment_status_detail');
    }

    public function currentYearInvoices()
    {
        return $this->hasMany(Invoice::class, 'customer_id', 'id')
            ->where("status", 2)
            ->whereYear('date', date("Y"))
            ->whereHas('customer_payment_status_detail')
            ->withSum('customer_payment_status_detail', 'amount');
//            ->with('customer_payment_status_detail');
    }

    public function totalPaidAmount()
    {
        return $this->invoices_new()->join('us_customer_account_payment_status_detail', 'invoices.id', '=', 'us_customer_account_payment_status_detail.invoice_id')
            ->sum('us_customer_account_payment_status_detail.amount');
    }

    public function getAllShipToAddressAttribute()
    {
        $shipTos = $this->customer_ship_to;
        $address = [];
        foreach ($shipTos as $ship_to) {
            $address[$ship_to->id] = $ship_to->complete_address;
        }
        return $address;
    }

    protected static function boot()
    {
        parent::boot();

        // e-comm only when sale_representative is assigned the FIRST time (create or later update).
        // Later sale-rep changes do not touch e-comm.
        static::saving(function ($customer) {
            static::applyEcommOnFirstSaleRepAssign($customer);
        });

        static::saved(function ($customer) {
            $key = spl_object_id($customer);
            if (!isset(static::$pendingEcommDbWrite[$key])) {
                return;
            }
            $value = (int) static::$pendingEcommDbWrite[$key];
            unset(static::$pendingEcommDbWrite[$key]);

            if (!\Illuminate\Support\Facades\Schema::hasColumn('customers', 'e-comm')) {
                return;
            }

            // Force hyphen column write (Eloquent can skip `e-comm`)
            \Illuminate\Support\Facades\DB::table('customers')
                ->where('id', $customer->id)
                ->update(['e-comm' => $value]);
        });

        static::created(function ($customer) {

            sendCustomerInOdoo($customer);
        });
    }

    /** @var array<int, int> spl_object_id => e-comm value to force-write after save */
    protected static $pendingEcommDbWrite = [];

    /**
     * Set e-comm only on first sale_representative assignment:
     * previous sale_representative was empty, new value is set.
     * If that first rep is e_com_user → e-comm=1, else e-comm=0.
     * Never changes e-comm again after that.
     */
    protected static function applyEcommOnFirstSaleRepAssign($customer): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('customers', 'e-comm')) {
            return;
        }

        $newSaleRepId = (int) ($customer->sale_representative ?? 0);
        if ($newSaleRepId < 1) {
            return;
        }

        // Already had a sale rep before this save → not first assign
        $originalSaleRepId = (int) ($customer->getOriginal('sale_representative') ?? 0);
        if ($originalSaleRepId > 0) {
            return;
        }

        // Create with sale_rep, or update null→sale_rep
        $isFirstAssign = !$customer->exists || $customer->isDirty('sale_representative');
        if (!$isFirstAssign) {
            return;
        }

        $ecomm = in_array($newSaleRepId, ecommerceSaleRepIds(), true) ? 1 : 0;
        $customer->setAttribute('e-comm', $ecomm);
        static::$pendingEcommDbWrite[spl_object_id($customer)] = $ecomm;
    }





    
    public function newQuery($excludeDeleted = true)
    {
        return parent::newQuery($excludeDeleted)->descending();
    }


    public function scopeDescending(Builder $builder): void
    {
        $builder->orderBy('id', 'desc');
    }

}
