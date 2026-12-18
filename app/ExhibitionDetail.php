<?php

namespace App;

use App\Models\ExhibitionDetailStatus;
use App\Models\GeneralExpenseDetail;
use http\Client\Curl\User;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class ExhibitionDetail extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $guarded = [];

    public function head(){
        return $this->hasOne(Exhibition::class,'id','p_id');
    }    public function user_name(){
        return $this->hasOne(\App\Models\User::class,'id','user_id');
    }  public function assign_names(){
        return $this->hasOne(\App\Models\User::class,'id','assign_id');
    }
    public function logs(){
        return $this->hasOne(Log::class,'ref_id','id')->where('type','Exhibition Visitor')->latest();
    }    public function log_last(){
        return $this->hasOne(Log::class,'ref_id','id')->where('type','Exhibition Visitor');
    }
    public function all_logs(){
        return $this->hasMany(Log::class,'ref_id','id');
    }
    public function status_name(){
        return $this->hasOne(ExhibitionDetailStatus::class,'id','status');
    }

}
