<?php

namespace App;

use App\Models\Location;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class CountrySource extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function countrySourceFileType(){
        return $this->hasMany(CountrySourcesFileType::class,'country_source_id','id');
    }
    public function location()
    {
        return $this->hasMany(Location::class,'country','id');
    }


}
