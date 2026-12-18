<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Mold extends Model implements Auditable
{
    use SoftDeletes, \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'ct_size',
        'mm',
        'description',
        'status'
    ];

    protected $appends = [
        'mold_name',
        'mold_code'
    ];

    public function getMoldNameAttribute()
    {
        $mm = $this->mm ?? $this->ct_size;

        return $this->ct_size . 'CT (' . $mm . 'mm)';
    }

    public function getMoldCodeAttribute()
    {
        return 'MOLD-' . str_pad($this->ct_size, 3, '0', STR_PAD_LEFT);
    }

    public function stock()
    {
        return $this->hasOne(InventoryStock::class, 'mold_id');
    }

    public function transactions()
    {
        return $this->hasMany(InventoryTransaction::class, 'mold_id');
    }

    public function rfqItems()
    {
        return $this->hasMany(RfqItem::class, 'mold_id');
    }
}
