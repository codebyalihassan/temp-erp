<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class CustomerPaymentMethod extends Model
{
    public function invoicePaymentHeads()
    {
        return $this->hasMany(InvoicePaymentHead::class, 'customer_payment_method_id');
    }
}
