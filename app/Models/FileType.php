<?php

namespace App\Models;

use App\Finishing;
use App\FinishingAttribute;
use App\FinishingOption;
use App\FinishingOptionFiletype;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable;


class FileType extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $appends = [
        'all_attributes',
        'all_attributes_all',
        'permanent_selected_option_ids',
        'all_material_finishes'
    ];

    public function options()
    {
        return $this->hasMany(FinishingOption::class, 'file_type', 'id');
    }
    public function options_all()
    {
        return $this->hasMany(FinishingOption::class, 'file_type', 'id')->where('status_active',1);
    }

    public function getPermanentSelectedOptionIdsAttribute()
    {
        return $this->options->where('select_type',"permanent_selected")->pluck('id')->toArray();
    }

    public function getAllAttributesAttribute()
    {
        $options = $this->options->groupBy('finishing_attribute')->toArray();
        $newOptions = [];
        foreach($options as $key => $value){
            $attr_name = DB::table('finishing_attributes')->where('id', $key)->first();
            $attr_name = strtolower(str_replace(" ", "_", $attr_name->name));
            $newOptions[$attr_name] = $value;
        }
        return json_encode($newOptions);
    }
    public function getAllAttributesAllAttribute()
    {
        $options = $this->options->groupBy('finishing_attribute')->toArray();
//        dd($options);
        $newOptions = [];
        foreach($options as $key => $value){
            $attr_name = DB::table('finishing_attributes')->where('id', $key)->first();
            $attr_name = strtolower(str_replace(" ", "_", $attr_name->name));
            $newOptions[$attr_name] = $value;
        }
        return json_encode($newOptions);
    }
    public function getAllMaterialFinishesAttribute()
    {
        $options = $this->options_all->groupBy('finishing_attribute')->toArray();
        $newOptions = [];
        foreach($options as $key => $value){
            $attr_name = DB::table('finishing_attributes')->where('id', $key)->first();
            $attr_name = strtolower(str_replace(" ", "_", $attr_name->name));
            $newOptions[$attr_name] = $value;
        }
        $newOptions['material']=UsOrderMaterial::where('active',1)->where('type',$this->id)->get();
        return json_encode($newOptions);
    }
    public function product()
    {
        return $this->hasMany(UsCustomerOrderImg::class, 'type', 'id')->where('status',1);
    }
    public function materials()
    {
        return $this->hasMany(UsOrderMaterial::class, 'type', 'id')->where('active',1);
    }

}
