<?php

namespace App;

use App\Models\FileType;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class CountrySourcesFileType extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $table="country_sources_xml_machine";
    public function finishingType(){
        return $this->hasMany(FinishingOption::class,'file_type','xml_machine_id');
    }
    public function machine(){
        return $this->hasOne(XmlMachine::class,'id','xml_machine_id');
    }

}
