<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class UsEstimateInvoiceFinishing extends Model
{
    protected $fillable = [
        'invoice_id',
        'detail_id',
        'finishing_option_id','updated_at'
    ];
    public $timestamps = true;

}
