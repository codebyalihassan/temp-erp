<?php

namespace App\Models;

use App\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ArtworkSignatureAgreement extends Model
{
    public const PENDING = 'PENDING';
    public const CREATING = 'CREATING';
    public const OUT_FOR_SIGNATURE = 'OUT_FOR_SIGNATURE';
    public const SIGNED = 'SIGNED';
    public const DECLINED = 'DECLINED';
    public const CANCELLED = 'CANCELLED';
    public const EXPIRED = 'EXPIRED';
    public const FAILED = 'FAILED';
    public const SUPERSEDED = 'SUPERSEDED';
    public const SIGNED_SUPERSEDED = 'SIGNED_SUPERSEDED';

    protected $guarded = [];

    protected $casts = [
        'proof_version' => 'integer',
        'provider_document_ids' => 'array',
        'provider_payload' => 'array',
        'spec_snapshot' => 'array',
        'submitted_at' => 'datetime',
        'viewed_at' => 'datetime',
        'signed_at' => 'datetime',
        'completed_at' => 'datetime',
        'declined_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'expired_at' => 'datetime',
        'last_webhook_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function (self $agreement) {
            if (!$agreement->public_id) {
                $agreement->public_id = hash('sha256', (string) Str::uuid() . Str::random(40));
            }
        });
    }

    public function pdf()
    {
        return $this->belongsTo(Pdf::class);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [
            self::SIGNED,
            self::DECLINED,
            self::CANCELLED,
            self::EXPIRED,
            self::FAILED,
            self::SUPERSEDED,
            self::SIGNED_SUPERSEDED,
        ], true);
    }
}
