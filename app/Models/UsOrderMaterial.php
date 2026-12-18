<?php

namespace App\Models;

use App\FinishingSourcePrice;
use App\MaterialLayer;
use App\UsMaterial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use OwenIt\Auditing\Contracts\Auditable;

class UsOrderMaterial extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $guarded =[];



    use HasFactory;

    public function finishing_source_prices(){
        return $this->hasMany(FinishingSourcePrice::class,'finishing_id')->where("type","material");
    }
    public function layer(){
        return $this->hasOne(MaterialLayer::class,'material_id');
    }
    // protected static function booted()
    // {
    //     static::addGlobalScope(new ActiveScope1);
    // }

    // public function scopeActive(Builder $builder): void
    // {
    //     $builder->withoutGlobalScope(ActiveScope1::class)
    //         ->where('active', 1);
    // }


}
class ActiveScope1 implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $builder->where('active', 1);
    }
}
