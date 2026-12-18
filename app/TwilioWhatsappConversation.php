<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class TwilioWhatsappConversation extends Model
{
    protected $guarded = [];

    public function contact()
    {
        return $this->belongsTo(TwilioContact::class);
    }
}
