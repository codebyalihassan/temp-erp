<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

use OwenIt\Auditing\Contracts\Auditable;

class ImpUrl extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $table = 'imp_urls';
    
    protected $fillable = [
        'name',
        'sort_order'
    ];
    
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
