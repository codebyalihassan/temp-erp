<?php

namespace App\Services;

use App\Models\Customer360AiAnalysis;
use App\Models\UsCustomerOrderLastest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Customer360Service
{
    /**
     * Ping the AI backend when a quote is created. Does not wait for analysis.
     */
    public static function pingNewQuote(UsCustomerOrderLastest $quote): void
    {
        $zohoId = preg_replace('/\D+/', '', (string) (optional($quote->customer)->zoho_ref_id ?? ''));
        if ($zohoId === '') {
            return;
        }

        $erpQuote = (new self())->buildQuoteContext((int) $quote->id, $zohoId);

        $baseUrl = rtrim((string) (
            config('services.zoho_ai.url')
            ?: preg_replace('#/api$#', '', (string) config('services.crm_ai.base_url'))
            ?: 'https://zoho-ai-backend.vercel.app'
        ), '/');

        $request = Http::withOptions([
            'timeout' => 0.1,         // Total request timeout (200ms)
            'connect_timeout' => 0.2, // Max time to establish connection (200ms)
        ])->acceptJson()->asJson();
        $apiKey = trim((string) (config('services.zoho_ai.key') ?: ''));
        if ($apiKey !== '') {
            $request = $request->withHeaders(['X-Api-Key' => $apiKey]);
        }

        $response = $request->post($baseUrl . '/api/erp/customer-360', [
            'query_id' => $quote->id,
            'customer_id' => $quote->customer_id,
            'zoho_id' => $zohoId,
            'source' => 'print247_erp',
            'erp_quote' => $erpQuote,
            'need_conversation' => true,
            'need_analysis' => true,
            'need_response_now' => false,
        ]);

        if (!$response->successful()) {
            Log::warning('Customer 360 ping failed for quote ' . $quote->id . ': HTTP ' . $response->status());
        }
    }

    /**
     * Ask Customer 360 to analyze this quote and store the AI response when it comes back in this call.
     * Runs on every move onto Pending Manager. A queued ack is saved later by the webhook.
     */
    public static function fetchAndSave(UsCustomerOrderLastest $quote): void
    {
        $quote->loadMissing('customer');
        $zohoId = preg_replace('/\D+/', '', (string) (optional($quote->customer)->zoho_ref_id ?? ''));
        if ($zohoId === '') {
            Log::channel('customer360aianalysis')->info('Customer 360 skipped: customer has no zoho_ref_id', [
                'query_id' => $quote->id,
                'customer_id' => $quote->customer_id,
            ]);
            return;
        }

        $erpQuote = (new self())->buildQuoteContext((int) $quote->id, $zohoId);
        if ($erpQuote === null) {
            return;
        }

        $body = self::pendingManagerRequest($zohoId, (int) $quote->id, (int) $quote->customer_id, $erpQuote);

        $lock = self::acquireSendLock((int) $quote->id, $zohoId);
        if ($lock === false) {
            Log::channel('customer360aianalysis')->info('Customer 360 skipped duplicate hit', [
                'query_id' => $quote->id,
                'customer_id' => $quote->customer_id,
            ]);
            return;
        }

        try {
        [$client, $endpoint] = self::clientAndEndpoint(false, 20);
        $response = $client->asJson()->post($endpoint, $body);
        if ($response->status() === 401) {
            Cache::forget('zoho_ai_crm_bearer_token');
            [$client, $endpoint] = self::clientAndEndpoint(true, 20);
            $response = $client->asJson()->post($endpoint, $body);
        }

        $payload = $response->json();
        $analysis = is_array($payload) ? ($payload['analysis'] ?? $payload['ai_analysis'] ?? null) : null;
        $conversation = is_array($payload) ? ($payload['conversations'] ?? $payload['conversation'] ?? null) : null;
        Customer360AiAnalysis::storeExchange(
            (int) $quote->id,
            (int) $quote->customer_id,
            $body,
            is_array($payload) ? $payload : $response->body(),
            is_array($analysis) ? $analysis : null,
            $conversation
        );

        if (!$response->successful() || !is_array($payload)) {
            Log::channel('customer360aianalysis')->warning('Customer 360 fetch failed for pending manager quote', [
                'query_id' => $quote->id,
                'status' => $response->status(),
                'body' => substr($response->body(), 0, 500),
            ]);
            return;
        }

        if (!self::payloadHasAnalysis($payload)) {
            Log::channel('customer360aianalysis')->info('Customer 360 analysis requested for pending manager quote', [
                'query_id' => $quote->id,
                'customer_id' => $quote->customer_id,
                'message' => $payload['message'] ?? null,
            ]);
            return;
        }

        Log::channel('customer360aianalysis')->info('Customer 360 AI response saved for pending manager quote', [
            'query_id' => $quote->id,
            'customer_id' => $quote->customer_id,
        ]);
        } finally {
            self::releaseSendLock($lock);
        }
    }

    /**
     * One upstream Customer 360 post at a time for a quote.
     * A second click or a second save while the first is running does not send another hit.
     *
     * @return resource|false|null false when a hit is already running
     */
    public static function acquireSendLock(int $quoteId, string $zohoId)
    {
        $name = $quoteId > 0 ? 'q' . $quoteId : 'z' . preg_replace('/\D+/', '', $zohoId);
        $dir = storage_path('framework/cache');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $fh = @fopen($dir . '/customer360-' . $name . '.lock', 'c');
        if (!is_resource($fh)) {
            return null;
        }
        if (!flock($fh, LOCK_EX | LOCK_NB)) {
            fclose($fh);
            return false;
        }

        return $fh;
    }

    /**
     * @param  resource|false|null  $fh
     */
    public static function releaseSendLock($fh): void
    {
        if (is_resource($fh)) {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    /**
     * Body posted when a quote moves to Pending Manager.
     * Customer 360 refresh sends this same request.
     *
     * @param  array<string,mixed>  $erpQuote
     * @return array<string,mixed>
     */
    public static function pendingManagerRequest(string $zohoId, int $quoteId, int $customerId, array $erpQuote): array
    {
        return [
            'query_id' => $quoteId,
            'customer_id' => $customerId,
            'zoho_id' => $zohoId,
            'source' => 'print247_erp',
            'erp_quote' => $erpQuote,
            'need_conversation' => true,
            'need_analysis' => true,
            'need_response_now' => false,
            'trigger' => 'pending_manager',
        ];
    }

    /**
     * @return array{0:\Illuminate\Http\Client\PendingRequest,1:string}
     */
    protected static function clientAndEndpoint(bool $forceLogin = false, int $timeout = 20): array
    {
        $baseUrl = rtrim((string) (
            config('services.zoho_ai.url')
            ?: preg_replace('#/api$#', '', (string) config('services.crm_ai.base_url'))
            ?: 'https://zoho-ai-backend.vercel.app'
        ), '/');
        $endpoint = $baseUrl . '/api/erp/customer-360';

        $apiKey = trim((string) (config('services.zoho_ai.key') ?: ''));
        if ($apiKey !== '') {
            return [
                Http::withHeaders(['X-Api-Key' => $apiKey])->timeout($timeout)->acceptJson(),
                $endpoint,
            ];
        }

        $token = self::crmAiBearerToken($forceLogin);
        if ($token === '') {
            throw new \RuntimeException('Customer 360 auth is not configured (set ZOHO_AI_ERP_API_KEY or CRM_AI credentials).');
        }

        return [
            Http::withToken($token)->timeout($timeout)->acceptJson(),
            $endpoint,
        ];
    }

    protected static function crmAiBearerToken(bool $force = false): string
    {
        $cacheKey = 'zoho_ai_crm_bearer_token';
        if (!$force) {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $baseUrl = rtrim((string) (config('services.crm_ai.base_url') ?: 'https://zoho-ai-backend.vercel.app/api'), '/');
        $email = (string) (config('services.crm_ai.email') ?: '');
        $password = (string) (config('services.crm_ai.password') ?: '');
        if ($email === '' || $password === '') {
            return '';
        }

        $login = Http::timeout(30)->post($baseUrl . '/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);

        $token = (string) ($login->json('token') ?: '');
        if ($token !== '') {
            Cache::put($cacheKey, $token, now()->addMinutes(50));
        }

        return $token;
    }

    /**
     * @param  array<string,mixed>  $payload
     */
    protected static function payloadHasAnalysis(array $payload): bool
    {
        $analysis = $payload['analysis'] ?? $payload['ai_analysis'] ?? null;
        if (is_array($analysis)) {
            if (trim((string) ($analysis['summary'] ?? '')) !== '') {
                return true;
            }
            if (($analysis['available'] ?? null) === true) {
                return true;
            }
            if (!empty($analysis['customer_needs']) || !empty($analysis['quote_vs_discussion'])) {
                return true;
            }
        }

        $conversation = $payload['conversations'] ?? $payload['conversation'] ?? null;

        return is_array($conversation) && $conversation !== [];
    }

    /**
     * @param  mixed  $value
     */
    protected static function encodeJson($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value)) {
            return $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @return array<string,mixed>|null
     */
    public function buildQuoteContext(int $quoteId, string $zohoId): ?array
    {
        $quote = UsCustomerOrderLastest::query()
            ->with([
                'customer:id,company_name,zoho_ref_id',
                'project:id,project_no,serial,customer_id,user_id',
                'sale_represent:id,name',
                'leadSource:id,display_value,actual_value,colour_code',
                'order_Detail' => function ($q) {
                    $q->orderBy('id');
                },
            ])
            ->find($quoteId);

        if (!$quote) {
            return null;
        }

        $customerZoho = preg_replace('/\D+/', '', (string) (optional($quote->customer)->zoho_ref_id ?? ''));
        if ($customerZoho !== '' && $customerZoho !== $zohoId) {
            return null;
        }

        $details = $quote->order_Detail ?: collect();
        $details->each(function ($detail) {
            if (method_exists($detail, 'setAppends')) {
                $detail->setAppends([]);
            }
        });

        $projects = $details->map(function ($detail) {
            $selected_tiers = json_decode($detail->selected_tier) ?? [1, 2, 3];
            $sku_names = json_decode($detail->sku_name) ?: [];
            $sku_qty_tiers = [
                1 => json_decode($detail->sku_qty1) ?: [],
                2 => json_decode($detail->sku_qty2) ?: [],
                3 => json_decode($detail->sku_qty3) ?: [],
            ];

            $skus = [];
            for ($i = 0; $i < count($sku_names); $i++) {
                $tiers = [];
                foreach ($selected_tiers as $tier) {
                    $tiers[$tier] = $sku_qty_tiers[$tier][$i] ?? null;
                }
                $skus[] = [
                    'name' => $sku_names[$i],
                    'tiers' => $tiers,
                ];
            }

            $finishes = $detail->all_finishing_name->pluck('name','id')->toArray();
            $priceonlyFinishes = onlyPricingFinishIds();
            $finishes = array_diff_key($finishes, array_flip($priceonlyFinishes));
            $finishes = array_values($finishes);

            return [
                'id' => (int) $detail->id,
                'job_name' => $detail->job_name,
                // 'category' => optional($detail->category)->name,
                'category' => optional(optional($detail->usOrderdelImg)->filetype)->name,
                'product' => optional($detail->usOrderdelImg)->img_name,
                'material' => optional($detail->material)->product_name,
                'dimension' => json_decode($detail->dimension),
                'skus' => $skus,
                'area' => $detail->area,
                'special_requirement' => $detail->special_requirement,
                'finishes' => $finishes,
            ];
        })->values()->all();

        return [
            'quote' => [
                'id' => (int) $quote->id,
                'customer_id' => (int) $quote->customer_id,
                'order_ref' => $quote->order_ref,
                'sale_representative_name' => optional($quote->sale_represent)->name,
                'status_order' => $quote->status_order,
                'job_date' => optional($quote->job_date)->format('Y-m-d') ?? $quote->job_date,
                'quote_date' => optional($quote->quote_date)->toDateTimeString(),
                'query_project_name' => $quote->query_project_name,
            ],
            'projects' => $projects,
        ];
    }
}
