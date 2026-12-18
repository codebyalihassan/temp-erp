<?php

namespace App;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class Referral extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $guarded = [];
    protected $appends = ["referral_code"];
    public function getReferralCodeAttribute($value)
    {
        $id = sprintf("%03d", $this->id);
        return "BA-$id-$value";
    }
    public function commissionLogs()
    {
        //get only after 2025-08-24
        return $this->hasMany(ReferralCommissionLog::class)->where('date', '>', '2025-08-24');
    }
    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
    public function firstCustomer()
    {
        return $this->hasOne(Customer::class);
    }
    public function referralBanks()
    {
        return $this->hasMany(ReferralBank::class);
    }
}
