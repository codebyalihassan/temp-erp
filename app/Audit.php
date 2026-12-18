<?php

namespace App;

use App\Events\AuditCreated;
use App\Models\User;
use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class Audit extends Model
{
    use HasFactory;

    public function auditable()
    {
        return $this->morphTo();
    }
    public function getAuditableTableName()
    {
        $auditableModel = $this->auditable_type;
        return (new $auditableModel)->getTable();
    }
    public function user_name(){
        return $this->belongsTo('App\Models\User','user_id','id');
    }
}
