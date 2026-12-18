<?php

namespace App\Jobs;

use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PrepareExhibitionQuoteStatusWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const EVENT_NAME = 'quote.status_changed';

    public $tries = 1;

    private int $quoteId;
    private ?int $previousStatus;
    private int $status;
    private string $eventId;
    private string $occurredAt;
    private ?array $changedBy;

    public function __construct(
        int $quoteId,
        ?int $previousStatus,
        int $status,
        string $eventId,
        string $occurredAt,
        ?array $changedBy
    ) {
        $this->quoteId = $quoteId;
        $this->previousStatus = $previousStatus;
        $this->status = $status;
        $this->eventId = $eventId;
        $this->occurredAt = $occurredAt;
        $this->changedBy = $changedBy;
    }

    public function handle(): void
    {
        $quote = UsCustomerOrderLastest::query()
            ->select([
                'id',
                'customer_id',
                'sale_representative_id',
                'ref_order_id',
                'job_date',
                'query_project_name',
                'created_at',
                'quote_date',
            ])
            ->with([
                'customer:id,name',
                'sale_represent:id,name,zoho_client_id',
            ])
            ->find($this->quoteId);

        if (!$quote) {
            Log::warning('Exhibition quote webhook was not prepared because the quote no longer exists.', [
                'quote_id' => $this->quoteId,
                'event_id' => $this->eventId,
            ]);
            return;
        }

        // Query only webhook fields instead of loading the large order_Detail
        // relation and its unused default relations/accessors.
        $details = UsCustomerOrderLatestDetails::query()
            ->select([
                'id',
                'us_customer_order_id',
                'job_name',
                'image',
                'board_id',
                'dimension',
                'sku_name',
                'sku_qty1',
                'sku_qty2',
                'sku_qty3',
                'final_price1',
                'final_price2',
                'final_price3',
                'final_unit_price1',
                'final_unit_price2',
                'final_unit_price3',
            ])
            ->with([
                'usOrderdelImg:id,img_name',
                'material:id,product_name',
            ])
            ->where('us_customer_order_id', $this->quoteId)
            ->get();

        $payload = [
            'event_id' => $this->eventId,
            'event' => self::EVENT_NAME,
            'occurred_at' => $this->occurredAt,
            'data' => [
                'rfq_id' => (int) $quote->id,
                'rfq_ref' => $quote->order_ref,
                'job_name' => $quote->query_project_name ?: optional($details->first())->job_name,
                'previous_status_order' => $this->previousStatus,
                'status_order' => $this->status,
                'created_at' => $this->iso8601($quote->created_at),
                'quoted_at' => $this->iso8601($quote->quote_date),
                'sale_representative' => $quote->sale_represent ? [
                    'id' => (int) $quote->sale_represent->id,
                    'name' => $quote->sale_represent->name,
                    'zoho_crm_user_id' => $quote->sale_represent->zoho_client_id === null
                        ? null
                        : (string) $quote->sale_represent->zoho_client_id,
                ] : [
                    'id' => null,
                    'name' => null,
                    'zoho_crm_user_id' => null,
                ],
                'customer' => $quote->customer ? [
                    'id' => (int) $quote->customer->id,
                    'name' => $quote->customer->name,
                ] : null,
                'details' => $details->map(function ($detail) {
                    return [
                        'id' => (int) $detail->id,
                        'job_name' => $detail->job_name,
                        'product_id' => $detail->image === null ? null : (string) $detail->image,
                        'product_name' => optional($detail->usOrderdelImg)->img_name,
                        'material_id' => $detail->board_id === null ? null : (int) $detail->board_id,
                        'material_name' => optional($detail->material)->product_name,
                        'dimension' => $this->decodeJsonArray($detail->dimension),
                        'sku_name' => $this->decodeJsonArray($detail->sku_name),
                        'sku_qty1' => $this->decodeJsonArray($detail->sku_qty1),
                        'sku_qty2' => $this->decodeJsonArray($detail->sku_qty2),
                        'sku_qty3' => $this->decodeJsonArray($detail->sku_qty3),
                        'final_price1' => $this->nullableFloat($detail->final_price1),
                        'final_price2' => $this->nullableFloat($detail->final_price2),
                        'final_price3' => $this->nullableFloat($detail->final_price3),
                        'final_unit_price1' => $this->nullableFloat($detail->final_unit_price1),
                        'final_unit_price2' => $this->nullableFloat($detail->final_unit_price2),
                        'final_unit_price3' => $this->nullableFloat($detail->final_unit_price3),
                    ];
                })->values()->all(),
                'changed_by' => $this->changedBy,
                'reason' => null,
            ],
        ];
        $body = json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES
                | JSON_UNESCAPED_UNICODE
                | JSON_PRETTY_PRINT
                | JSON_THROW_ON_ERROR
        );

        Log::info('Exhibition quote webhook payload prepared.', [
            'event_id' => $this->eventId,
            'quote_id' => $this->quoteId,
            'status_order' => $this->status,
            'detail_count' => count($payload['data']['details']),
            'body_bytes' => strlen($body),
        ]);

        SendExhibitionQuoteStatusWebhook::dispatch($this->eventId, $body)
            ->onConnection(config('services.quote_notifications.queue_connection', 'database'))
            ->onQueue(config('services.quote_notifications.queue', 'quote-notifications'));
    }

    private function iso8601($value): ?string
    {
        if (!$value) {
            return null;
        }

        return ($value instanceof Carbon ? $value : Carbon::parse($value))->toIso8601String();
    }

    private function decodeJsonArray($value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function nullableFloat($value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }
}
