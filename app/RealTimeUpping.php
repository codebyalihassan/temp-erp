<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class RealTimeUpping extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'pdf_id',
        'cad_no',
        'dimension',
        'dxf_file',
        'dxf_source',
        'quantity',
        'no_of_ups',
        'api_success',
        'http_code',
        'api_product_id',
        'api_response',
        'image_paths',
        'image_urls',
        'xml_content',
        'xml_output_content',
    ];

    protected $casts = [
        'api_success' => 'boolean',
        'quantity' => 'integer',
        'no_of_ups' => 'integer',
        'http_code' => 'integer',
    ];
}
