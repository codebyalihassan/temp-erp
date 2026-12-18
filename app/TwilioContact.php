<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use OwenIt\Auditing\Contracts\Auditable;


class TwilioContact extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $guarded = [];

    public function conversation()
    {
        return $this->hasOne(TwilioConversation::class,'contact_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }


    public function wp_conversation()
    {
        return $this->hasOne(TwilioWhatsappConversation::class,'contact_id');
    }
//    public function getPhoneAttribute()
//    {
//        $arr = json_decode($this->numbers);
//        $phones = [];
//        foreach($arr as $a) {
//            $phones[] = '1'.preg_replace('/[^0-9]/', '', $a);
//        }
//        return $phones;
//    }
}
