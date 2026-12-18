<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer360AiAnalysis extends Model
{
    protected $table = 'customer_360_ai_analysis';

    protected $fillable = [
        'response',
        'query_id',
        'customer_id',
        'ai_analysis',
        'conversation',
        'payload',
    ];

    /**
     * Save the Customer 360 request payload with whatever the API returned.
     *
     * @param  array<string,mixed>|null  $payload
     * @param  mixed  $response
     * @param  mixed  $analysis
     * @param  mixed  $conversation
     */
    public static function storeExchange(?int $queryId, ?int $customerId, ?array $payload, $response, $analysis = null, $conversation = null): void
    {
        try {
            self::ensurePayloadColumn();
            self::create([
                'query_id' => $queryId,
                'customer_id' => $customerId,
                'payload' => self::encodeStored($payload),
                'ai_analysis' => self::encodeStored($analysis),
                'conversation' => self::encodeStored($conversation),
                'response' => self::encodeStored($response),
            ]);
        } catch (\Throwable $e) {
            \Log::channel('customer360aianalysis')->warning('Customer 360 payload save failed', [
                'query_id' => $queryId,
                'customer_id' => $customerId,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public static function ensurePayloadColumn(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }

        if (!\Illuminate\Support\Facades\Schema::hasColumn('customer_360_ai_analysis', 'payload')) {
            \Illuminate\Support\Facades\Schema::table('customer_360_ai_analysis', function ($table) {
                $table->longText('payload')->nullable();
            });
        }

        $ready = true;
    }

    /**
     * @param  mixed  $value
     */
    protected static function encodeStored($value): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }
        if (is_string($value)) {
            return $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
