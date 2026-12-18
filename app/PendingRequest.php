<?php

namespace App;

use App\Models\FileType;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class PendingRequest extends Model implements Auditable
{

    use \OwenIt\Auditing\Auditable;

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function actionBy()
    {
        return $this->belongsTo(User::class, "action_by");
    }
    public function fileType()
    {
        return $this->belongsTo(FileType::class);
    }
    public function finishingAttribute()
    {
        return $this->belongsTo(FinishingAttribute::class,'finishing_attribute');
    }

}
