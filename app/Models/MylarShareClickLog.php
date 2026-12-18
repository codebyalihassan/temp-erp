<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MylarShareClickLog extends Model
{
    protected $table = 'mylar_share_click_logs';

    protected $guarded = [];

    protected $casts = [
        'meta' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(UsCustomerOrderLastest::class, 'query_id');
    }

    public function detail()
    {
        return $this->belongsTo(UsCustomerOrderLatestDetails::class, 'detail_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

