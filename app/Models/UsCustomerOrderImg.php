<?php

namespace App\Models;

use App\FinishingOption;
use App\UsCustomerOrderImgFinishingOption;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;
use Illuminate\Support\Facades\Http;

class UsCustomerOrderImg extends Model  implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public static $volumaticshowarray = [
        '0' => 'No Show Volumatic Weights',
        '1' => 'Show Volumatic Weight',
        '2' => 'Show and Calculate Shipment Via Volumatic Weight',
    ];
    public function getVolumaticOption()
    {
        return self::$volumaticshowarray[$this->volumatic_show] ?? 'Unknown Option';
    }

    protected $table = 'us_customer_order_img';

//    protected $appends = [
//        'options_select_type'
//    ];
    public function filetype(){

        return $this->hasOne(FileType::class ,'id', 'type');

    }
    public function options()
    {
        return $this->belongsToMany(FinishingOption::class, 'us_customer_order_img_finishing_options', 'us_customer_order_img_id', 'finishing_option_id');
    }

    public function finishingOptionsPivot()
    {
        return $this->hasMany(UsCustomerOrderImgFinishingOption::class);
    }

    public function getOptionsSelectTypeAttribute()
    {
        $options = $this->finishingOptionsPivot;
        if($options->count()){
            return $options->pluck("select_type","finishing_option_id")->toArray();
        }
        return [];
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function ($record) {
            //if folding carton only
            if ($record->type == 2 && isDomainLive()) {

                $payload = $record->toArray();

                \Log::info($payload);
                Http::post('https://erp.biotecherp.work/api/fetch/print247/product', $payload
                );
            }
        });

        static::updated(function ($record) {
            //if folding carton only
            if ($record->type == 2 && isDomainLive()) {

                $payload = $record->toArray();

                \Log::info($payload);
                Http::post('https://erp.biotecherp.work/api/fetch/print247/product', $payload
                );
            }


        });
    }

}
