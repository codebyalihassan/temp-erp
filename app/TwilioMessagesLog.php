<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class TwilioMessagesLog extends Model
{

    protected $guarded = [];
    public function conversation()
    {
        return $this->belongsTo(TwilioConversation::class);
    }
}
