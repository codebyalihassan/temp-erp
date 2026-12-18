<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;


class ReferralTransaction extends Model implements Auditable
{
     use \OwenIt\Auditing\Auditable, SoftDeletes;

     protected $guarded = [];

     public function user()
     {
         return $this->belongsTo('App\Models\User');
     }
     public function referral()
     {
         return $this->belongsTo('App\Referral');
     }
}
