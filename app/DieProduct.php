<?php

namespace App;

use App\Models\UsCustomerOrderImg;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class DieProduct extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'die_board_id',
        'product_id',
        'dimensions',
        'ups',
    ];

    protected $casts = [
        'dimensions' => 'array',
        'ups' => 'integer',
    ];

    public function dieBoard()
    {
        return $this->belongsTo(DieBoard::class, 'die_board_id');
    }

    public function orderSubCategory()
    {
        return $this->belongsTo(UsCustomerOrderImg::class, 'product_id');
    }
}
