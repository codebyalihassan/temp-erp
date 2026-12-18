<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QueryDetailAttachment extends Model
{
    protected $fillable = [
        'query_detail_id',
        'draft_token',
        'url',
        'name',
        'file_type',
        'mime',
        'created_by',
    ];

    public function queryDetail()
    {
        return $this->belongsTo(UsCustomerOrderLatestDetails::class, 'query_detail_id');
    }
}
