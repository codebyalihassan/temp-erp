<?php

namespace App;

use App\Models\Customer;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable;

class InvoicePaymentHead extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable, SoftDeletes;
    protected $fillable = [
        'name',
        'description',
        'type',
        'date',
        'customer_id',
        'total_amount',
        'attachment',
        'remarks',
        'customer_payment_method_id',
        'memo',
        'odoo_id',
        'commision_month',
        'sale_rep',
        'is_verified',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
    ];

    protected $appends = ['payment_ref','total_payment_used','invoices_ids'];

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by')->withoutGlobalScopes();
    }

    public function getPaymentRefAttribute()
    {
        return sprintf('%04d', $this->id) . date('-Y-m', strtotime($this->date));
    }

    public function customerPaymentMethod()
    {
        return $this->belongsTo(CustomerPaymentMethod::class, 'customer_payment_method_id');
    }

    public function paymentDetails()
    {
        return $this->hasMany(UsCustomerAccountPaymentStatusDetail::class, 'payment_head_id');
    }
    public function customer()
    {
        return $this->hasOne(Customer::class, 'id', 'customer_id');
    }
    public function users()
    {
        return $this->belongsTo(User::class, 'sale_rep')->withoutGlobalScopes();
    }
    public function getTotalPaymentUsedAttribute()
    {
        return $this->paymentDetails->sum('amount');
    }

    public function getInvoicesIdsAttribute()
    {
        return $this->paymentDetails
            ->pluck('invoice_id')    // get all invoice IDs
            ->unique()               // remove duplicates
            ->values()               // reset index
            ->implode(',');          // join with commas
    }



    
    protected static function boot()
    {
        parent::boot();


        // Event when updating a payment record
        static::created(function ($modal) {
            $data = [];
            $isCelebration = true;
            $amount = (int) $modal->total_amount;
            $agentName = $modal->users->name;
            $isPremium = false;
            if($amount > 5000){
                $currentMonth = date("Y-m");
                $targetAmount = DB::table("invoice_payment_heads")
                    ->where("id", "!=", $modal->id)
                    ->where("commision_month",$currentMonth)
                    ->max("total_amount");
                if($amount > $targetAmount){
                    $isPremium = true;
                }
            }
            $data = compact('isCelebration', 'amount', 'agentName', 'isPremium');
            triggerRailwayEvent($data);
        });
    }

}
