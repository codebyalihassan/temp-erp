<?php

namespace App;

use App\Models\FileType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use OwenIt\Auditing\Contracts\Auditable;


class QueryAttributeOption extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;




    public function file_types()
        {
            return $this->belongsToMany(FileType::class, 'filetype_query_attribute_options', 'query_attribute_option_id', 'file_type_id'); // Assuming 'file_types' is the additional field in the pivot table
        }

        public function optionDetail()
        {
            return $this->hasMany(QueryAttributeOption::class,'id','query_attribute_option_id');
        }


//    protected static function boot()
//    {
//        parent::boot();
//
//        static::created(function ($record) {
//            //if folding carton only
//            if ($record->type == 2) {
//
//                $payload = $record->toArray();
//
//                \Log::info($payload);
//                Http::post('https://biotecherp.work/api/fetch/print247/product', $payload
//                );
//            }
//        });
//
//        static::updated(function ($record) {
//            //if folding carton only
//            if ($record->type == 2) {
//
//                $payload = $record->toArray();
//
//                \Log::info($payload);
//                Http::post('https://biotecherp.work/api/fetch/print247/product', $payload
//                );
//            }
//
//
//        });
//    }
}
