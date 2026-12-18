<?php

namespace App;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;


class TwilioCallLog extends Model
{
//    protected $table = 'twilio_call2023';

    protected $guarded = [];

    public function user(){
        return $this->belongsTo(User::class);
    }
    public function customer(){
    return $this->belongsTo(TwilioContact::class, 'customer_number', 'number');
}

}
