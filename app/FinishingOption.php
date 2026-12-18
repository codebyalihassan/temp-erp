<?php

namespace App;

use App\Models\FileType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use OwenIt\Auditing\Contracts\Auditable;


class FinishingOption extends Model implements Auditable
{

    use \OwenIt\Auditing\Auditable;
    protected $table;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $userId = auth()->id();

        $this->table = ($userId == 43)
            ? 'finishing_options'
            : 'finishing_options';
    }
    

    protected $appends = ["prices"];

    public function attribute()
    {
        return $this->belongsTo(FinishingAttribute::class, 'finishing_attribute');
    }

    public function finishing_option_file_type()
    {
        return $this->hasMany(FinishingOptionFiletype::class);
    }

    public function finishing_source_prices()
    {
        return $this->hasMany(FinishingSourcePrice::class, 'finishing_id')->where("type", "finishes");
    }


    public function file_type_relation()
    {
        return $this->belongsTo(FileType::class, 'file_type');
    }

    public function parent()
    {
        return $this->belongsTo(FinishingOption::class, 'p_finish_id');
    }

    public function children()
    {
        return $this->hasMany(FinishingOption::class, 'p_finish_id');
    }
    protected static function boot()
    {
        parent::boot();
        static::created(function ($model) {
            if ($model->order_no == null) {
                $max = FinishingOption::max('order_no');
                $model->order_no = $max + 1;
                $model->save();
            }
        });
    }
    public function getPricesAttribute()
    {
        $prices = $this->finishing_source_prices->toArray();
        $arr = [];
        foreach ($prices as $price) {
            $country = $price["country_source_id"] === 1 ? "pak" : ($price["country_source_id"] === 2 ? "china" : "usa");
            $active = !empty($price["sqm_price"]) ? "sqm_price" : (!empty($price["unit_price"]) ? "unit_price" : (!empty($price["sheet_price"]) ? "sheet_price" : (!empty($price["kg_price"]) ? "kg_price"  : null)));
            //            $arr[$country] = ["startup_price"=>$price["startup_price"],"active"=>$active,"$active"=>$price[$active]];
        }
        return $arr;
    }
}
