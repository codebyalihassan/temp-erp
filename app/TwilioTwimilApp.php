<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class TwilioTwimilApp extends Model
{
    protected $guarded = [];
    public function user()
    {
        return $this->belongsTo('App\Models\User');
    }

    public function contacts()
    {
        return $this->hasMany('App\TwilioContact','user_id', 'user_id');
    }


    public function getAllContactsAttribute()
    {
        $arr = $this->contacts->pluck('name','id')->toArray();
        return json_encode($arr);
    }
}
