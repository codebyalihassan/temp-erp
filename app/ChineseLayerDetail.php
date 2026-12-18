<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class ChineseLayerDetail extends Model
{
    protected $fillable = [
        'chinese_name',
        'chinese_id',
        'layer_id',
        'thickness',
    ];

    public function layer()
    {
        return $this->belongsTo(ChineseLayer::class, 'layer_id');
    }
}
