<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZohoSignClientProfile extends Model
{
    protected $table = 'zoho_sign_client_profiles';

    protected $fillable = [
        'account_name',
        'account_email',
        'client_id',
        'client_secret',
        'is_active',
    ];

    protected $casts = [
        'client_secret' => 'encrypted',
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'client_secret',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function maskedClientId(): string
    {
        $id = (string) $this->client_id;
        if (strlen($id) <= 8) {
            return str_repeat('*', strlen($id));
        }

        return substr($id, 0, 4) . str_repeat('*', max(4, strlen($id) - 8)) . substr($id, -4);
    }
}
