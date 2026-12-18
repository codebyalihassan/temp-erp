<?php

namespace App\Models;

use App\CountrySource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Location extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    use HasFactory;
    protected $table = 'locations';
    public function location_wise_finishing()
    {
       return $this->hasMany(LocationWiseFinishingOption::class,'location_id','id');
    }
    public function location_wise_material()
    {
       return $this->hasMany(LocationWiseMaterialOption::class,'location_id','id');
    }
    public function country_name()
    {
        return $this->hasone(CountrySource::class,'id','country');
    }


}
