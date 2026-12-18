<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class ChineseLayer extends Model
{
    public function details()
    {
        return $this->hasMany(ChineseLayerDetail::class, 'layer_id');
    }

    public function getDisplayNameAttribute()
    {
        if (!empty($this->name)) {
            return $this->name;
        }

        if (!empty($this->layer_name)) {
            return $this->layer_name;
        }

        return 'Layer #' . $this->id;
    }
}
