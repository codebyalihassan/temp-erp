<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class ZohoSignSetting extends Model
{
    protected $table = 'zoho_sign_settings';

    protected $fillable = [
        'key',
        'value',
        'is_encrypted',
        'type',
    ];

    protected $casts = [
        'is_encrypted' => 'boolean',
    ];

    public function getPlainValueAttribute(): ?string
    {
        if ($this->value === null || $this->value === '') {
            return $this->value;
        }

        if (!$this->is_encrypted) {
            return $this->value;
        }

        try {
            return Crypt::decryptString($this->value);
        } catch (\Throwable $exception) {
            return null;
        }
    }

    public function setPlainValue(?string $value, bool $encrypt = false): void
    {
        $this->is_encrypted = $encrypt;
        $this->value = ($encrypt && $value !== null && $value !== '')
            ? Crypt::encryptString($value)
            : $value;
    }
}
