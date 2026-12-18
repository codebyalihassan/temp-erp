<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditBackup extends Model
{
    protected $fillable = [
        'id','user_type','user_id','event','auditable_type','auditable_id','old_values','new_values','url','ip_address','user_agent','tags' // Add 'id' field here
        // other fillable fields...
    ];

    use HasFactory;
}
