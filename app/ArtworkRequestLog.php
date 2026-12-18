<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class ArtworkRequestLog extends Model
{
    protected $table = 'artwork_request_logs';
    
    protected $fillable = [
        'artwork_id',
        'artwork_ref',
        'image_url',
        'extracted_text',
        'words_count',
        'spell_errors_count',
        'grammar_errors_count',
        'sentences_count',
        'status',
        'error_message',
        'request_data',
        'ip_address',
        'user_agent',
        'user_id'
    ];
    
    protected $casts = [
        'request_data' => 'array',
        'words_count' => 'integer',
        'spell_errors_count' => 'integer',
        'grammar_errors_count' => 'integer',
        'sentences_count' => 'integer',
    ];
    
    /**
     * Get the artwork (PDF) associated with this log
     */
    public function artwork()
    {
        return $this->belongsTo(Pdf::class, 'artwork_id');
    }
    
    /**
     * Get the user who made the request
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

