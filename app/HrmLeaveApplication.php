<?php

namespace App;

use App\Models\ActiveScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class HrmLeaveApplication extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $appends = ["total_days", "dates", "un_paid_leaves"];

    public function user()
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(ActiveScope::class);
    }

    public function getTotalDaysAttribute()
    {
        return count($this->getDatesAttribute());
    }

    function getDatesAttribute(): array
    {
        $dateArray = [];
        $currentDate = new \DateTime($this->from);

        while ($currentDate <= new \DateTime($this->to)) {
            $dateArray[] = $currentDate->format('Y-m-d');
            $currentDate->modify('+1 day');
        }

        return $dateArray;
    }
}
