<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class GeneralExpense extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function expense_detail(){
        return $this->hasMany(GeneralExpenseDetail::class,'general_expense_id','id')->with('expense_head');
    }


    public function payment_transaction(){
        return $this->belongsTo(PaymentTransaction::class,'id','reference_id')->where('reference_type','general');
    }

}
