<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpDevice extends Model
{
    protected $table = 'erp_devices';

    protected $fillable = [
        'device_uuid',
        'device_name',
        'browser_name',
        'browser_version',
        'user_agent',
        'user_agent_data',
        'user_agent_brands',
        'user_agent_mobile',
        'os_name',
        'os_version',
        'platform',
        'architecture',
        'hardware_concurrency',
        'device_memory',
        'max_touch_points',
        'screen_width',
        'screen_height',
        'screen_avail_width',
        'screen_avail_height',
        'screen_color_depth',
        'screen_pixel_depth',
        'device_pixel_ratio',
        'language',
        'languages',
        'timezone',
        'timezone_offset',
        'cookie_enabled',
        'online_status',
        'do_not_track',
        'touch_support',
        'pdf_viewer_enabled',
        'local_storage_available',
        'session_storage_available',
        'webgl_available',
        'webgl_renderer',
        'webgl_vendor',
        'device_signature',
        'last_change_meta',
        'first_seen_at',
        'last_seen_at',
    ];

    protected $casts = [
        'user_agent_data' => 'array',
        'user_agent_brands' => 'array',
        'user_agent_mobile' => 'boolean',
        'languages' => 'array',
        'cookie_enabled' => 'boolean',
        'online_status' => 'boolean',
        'touch_support' => 'boolean',
        'pdf_viewer_enabled' => 'boolean',
        'local_storage_available' => 'boolean',
        'session_storage_available' => 'boolean',
        'webgl_available' => 'boolean',
        'last_change_meta' => 'array',
        'device_memory' => 'float',
        'device_pixel_ratio' => 'float',
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function loginSessions(): HasMany
    {
        return $this->hasMany(ErpLoginSession::class, 'device_id');
    }
}
