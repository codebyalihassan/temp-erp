<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use OwenIt\Auditing\Contracts\Auditable;

class InventoryTransaction extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    
    protected $fillable = [
        'transaction_date',
        'mold_id',
        'transaction_type',
        'reference_number',
        'customer_id',
        'order_id',
        'quantity',
        'balance_before',
        'balance_after',
        'user_id',
        'remarks'
    ];

    public function mold()
    {
        return $this->belongsTo(Mold::class, 'mold_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function customer()
    {
        return $this->belongsTo(\App\Models\Customer::class, 'customer_id');
    }
}
