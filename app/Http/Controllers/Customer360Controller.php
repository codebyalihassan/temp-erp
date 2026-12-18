<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Customer360AiAnalysis;
use App\Models\UsCustomerOrderLastest;
use App\Services\Customer360Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class Customer360Controller extends Controller
{
    /** Folder label for the current request log. */
    protected string $logFolderName = 'unknown';

    /** Quote / customer from the ERP request, kept when a refresh call omits the quote body. */
    protected int $requestQuoteId = 0;

    protected int $requestCustomerId = 0;

    /** @var array<string,mixed>|null */
    protected ?array $lastUpstreamBody = null;

    /** @var array<string,mixed>|null */
    protected ?array $erpQuoteForSave = null;
    /**
     * Proxy Customer 360 for ERP UI (keeps API key / token server-side).
     * zoho_id = customers.zoho_ref_id
     *
     * Optionally accepts quote_id (current ERP quote / query). Quote + projects
     * are built server-side and forwarded with the upstream Customer 360 call.
     */
    public function show(Request $request)
    {
        if (!checkUserRoles('developer', 'it_department')) {
            return response()->json([
                'success' => false,
                'error' => 'UNAUTHORIZED',
                'message' => 'Only developers can access Customer 360 conversations.',
            ], 403);
        }

        $zohoId = preg_replace('/\D+/', '', (string) (
            $request->input('zoho_id')
            ?: $request->query('zoho_id', '')
        ));
        if ($zohoId === '') {
            return response()->json([
                'success' => false,
                'error' => 'BAD_REQUEST',
                'message' => 'zoho_id is required (digits only).',
            ], 400);
        }

        $this->logFolderName = $this->customerLogFolder($zohoId);

        $quoteId = (int) ($request->input('quote_id') ?: $request->query('quote_id', 0));
        $this->requestQuoteId = $quoteId;
        $erpQuote = null;
        if ($quoteId > 0) {
            $erpQuote = app(Customer360Service::class)->buildQuoteContext($quoteId, $zohoId);
            if ($erpQuote === null) {
                return response()->json([
                    'success' => false,
                    'error' => 'BAD_REQUEST',
                    'message' => 'Quote not found or does not belong to this customer.',
                ], 404);
            }
        }

        $this->erpQuoteForSave = $erpQuote;
        $this->requestCustomerId = (int) ($erpQuote['quote']['customer_id'] ?? 0);
        if ($this->requestCustomerId <= 0) {
            $this->requestCustomerId = (int) (Customer::query()->where('zoho_ref_id', $zohoId)->value('id') ?: 0);
        }

        $refresh = $request->boolean('refresh');
        // Refresh posts the same body as Pending Manager, including the quote.
        $upstreamQuote = $erpQuote;

        // Opening the modal only shows saved data. Vercel is hit (and logged) on Reload only.
        if (!$refresh) {
            return $this->storedCustomer360Response(
                $quoteId,
                $erpQuote,
                'No saved Customer 360 data yet. Press Reload to fetch it.'
            );
        }

        $lock = Customer360Service::acquireSendLock($quoteId, $zohoId);
        if ($lock === false) {
            return $this->storedCustomer360Response($quoteId, $erpQuote, 'Customer 360 request is already in progress.');
        }

        try {
            [$client, $endpoint] = $this->makeClientAndEndpoint();
            $response = $this->callCustomer360($client, $endpoint, $zohoId, $upstreamQuote, $refresh);

            if ($response->status() === 401) {
                Cache::forget('zoho_ai_crm_bearer_token');
                [$client, $endpoint] = $this->makeClientAndEndpoint(true);
                $response = $this->callCustomer360($client, $endpoint, $zohoId, $upstreamQuote, $refresh);
            }

            $payload = $response->json();
            $status = $response->status();

            if (!is_array($payload)) {
                $raw = trim($response->body());
                $payload = [
                    'success' => false,
                    'error' => 'INTERNAL_ERROR',
                    'message' => $this->isQueueText($raw) ? $raw : 'Unexpected response from Customer 360 API.',
                    'raw' => $raw,
                ];
            }

            $payload = $this->mergeStoredAnalysis($payload, $quoteId, $erpQuote);
            $payload['erp_quote_attached'] = $erpQuote !== null;
            if ($erpQuote !== null && empty($payload['erp_quote'])) {
                $payload['erp_quote'] = $erpQuote;
            }
            $payload['conversations'] = $this->conversationList($payload);

            $analysis = is_array($payload['analysis'] ?? null) ? $payload['analysis'] : [];
            $hasAnalysis = trim((string) ($analysis['summary'] ?? '')) !== ''
                || ($analysis['available'] ?? null) === true
                || !empty($analysis['customer_needs'])
                || !empty($analysis['quote_vs_discussion']);
            if ($payload['conversations'] !== [] || $hasAnalysis) {
                $payload['success'] = true;
                if ($status >= 400) {
                    $status = 200;
                }
            } elseif ($this->isQueueAcknowledgement($payload)) {
                $payload['success'] = true;
                $payload['pending'] = true;
                $payload['message'] = $payload['message']
                    ?: ($payload['queue_message'] ?? 'The analysis is sent to the ERP webhook when ready.');
                $status = 200;
            }

            return response()->json($payload, $status);
        } catch (\Throwable $e) {
            $failedBody = $this->lastUpstreamBody ?: [
                'zoho_id' => $zohoId,
                'source' => 'print247_erp',
                'erp_quote' => $erpQuote,
            ];
            $this->writeCustomer360Log('', $failedBody, null, $e->getMessage());
            $this->saveCustomer360Exchange($failedBody, null);

            return response()->json([
                'success' => false,
                'error' => 'INTERNAL_ERROR',
                'message' => $e->getMessage(),
            ], 500);
        } finally {
            Customer360Service::releaseSendLock($lock);
        }
    }

    /**
     * @param  array<string,mixed>|null  $erpQuote
     */
    protected function storedCustomer360Response(int $quoteId, ?array $erpQuote, string $message)
    {
        $payload = [
            'success' => true,
            'pending' => true,
            'message' => $message,
            'erp_quote_attached' => $erpQuote !== null,
        ];
        if ($erpQuote !== null) {
            $payload['erp_quote'] = $erpQuote;
        }
        $payload = $this->mergeStoredAnalysis($payload, $quoteId, $erpQuote);
        $payload['conversations'] = $this->conversationList($payload);

        $analysis = is_array($payload['analysis'] ?? null) ? $payload['analysis'] : [];
        $hasAnalysis = trim((string) ($analysis['summary'] ?? '')) !== ''
            || ($analysis['available'] ?? null) === true
            || !empty($analysis['customer_needs'])
            || !empty($analysis['quote_vs_discussion']);
        if ($payload['conversations'] !== [] || $hasAnalysis) {
            $payload['success'] = true;
            unset($payload['pending']);
        }

        return response()->json($payload);
    }

    /**
     * Always POST Customer 360 with zoho_id + current quote payload when available.
     *
     * @param  \Illuminate\Http\Client\PendingRequest  $client
     * @param  array<string,mixed>|null  $erpQuote
     * @return \Illuminate\Http\Client\Response
     */
    protected function callCustomer360($client, string $endpoint, string $zohoId, ?array $erpQuote, bool $refresh = false)
    {
        if ($refresh && is_array($erpQuote)) {
            $body = Customer360Service::pendingManagerRequest(
                $zohoId,
                (int) ($erpQuote['quote']['id'] ?? $this->requestQuoteId),
                (int) ($erpQuote['quote']['customer_id'] ?? $this->requestCustomerId),
                $erpQuote
            );
        } else {
            $body = [
                'zoho_id' => $zohoId,
                'source' => 'print247_erp',
                'need_conversation' => true,
                'need_analysis' => true,
                'need_response_now' => true,
            ];
            if ($refresh) {
                $body['refresh'] = true;
            }
            if ($erpQuote !== null) {
                $body['query_id'] = $erpQuote['quote']['id'] ?? null;
                $body['customer_id'] = $erpQuote['quote']['customer_id'] ?? null;
                $body['erp_quote'] = $erpQuote;
            }
        }

        $this->lastUpstreamBody = $body;
        $response = $client->asJson()->post($endpoint, $body);
        $this->writeCustomer360Log($endpoint, $body, $response);
        $this->saveCustomer360Exchange($body, $response);

        return $response;
    }

    /**
     * Persist the outbound Customer 360 payload and the upstream body.
     *
     * @param  array<string,mixed>  $body
     * @param  \Illuminate\Http\Client\Response|null  $response
     */
    protected function saveCustomer360Exchange(array $body, $response): void
    {
        $decoded = $response ? $response->json() : null;
        $analysis = null;
        $conversation = null;
        if (is_array($decoded)) {
            $candidate = $decoded['analysis'] ?? $decoded['ai_analysis'] ?? null;
            if (is_array($candidate) && $candidate !== []) {
                $analysis = $candidate;
            }
            $conversation = $decoded['conversations'] ?? $decoded['conversation'] ?? null;
        }

        $storedPayload = $body;
        if (!isset($storedPayload['erp_quote']) && is_array($this->erpQuoteForSave)) {
            $storedPayload['erp_quote'] = $this->erpQuoteForSave;
            $storedPayload['query_id'] = $storedPayload['query_id'] ?? ($this->erpQuoteForSave['quote']['id'] ?? null);
            $storedPayload['customer_id'] = $storedPayload['customer_id'] ?? ($this->erpQuoteForSave['quote']['customer_id'] ?? null);
        }

        $queryId = isset($storedPayload['query_id']) ? (int) $storedPayload['query_id'] : $this->requestQuoteId;
        $customerId = isset($storedPayload['customer_id']) ? (int) $storedPayload['customer_id'] : $this->requestCustomerId;

        Customer360AiAnalysis::storeExchange(
            $queryId > 0 ? $queryId : null,
            $customerId > 0 ? $customerId : null,
            $storedPayload,
            is_array($decoded) ? $decoded : ($response ? $response->body() : null),
            $analysis,
            $conversation
        );
    }

    protected function isQueueAcknowledgement(array $payload): bool
    {
        $message = strtolower((string) ($payload['message'] ?? $payload['queue_message'] ?? $payload['raw'] ?? ''));

        return $this->isQueueText($message);
    }

    protected function isQueueText(string $message): bool
    {
        $message = strtolower($message);

        return str_contains($message, 'already received')
            || str_contains($message, 'webhook when ready')
            || str_contains($message, 'quote(s) queued');
    }

    /**
     * Quote analysis arrives later on /api/customer-360-ai-analysis.
     *
     * @param  array<string,mixed>  $payload
     * @param  array<string,mixed>|null  $erpQuote
     * @return array<string,mixed>
     */
    protected function mergeStoredAnalysis(array $payload, int $quoteId, ?array $erpQuote): array
    {
        $customerId = (int) ($erpQuote['quote']['customer_id'] ?? 0) ?: $this->requestCustomerId;
        if ($quoteId <= 0 && $customerId <= 0) {
            return $payload;
        }

        $query = Customer360AiAnalysis::query()->orderByDesc('id');
        if ($quoteId > 0) {
            $query->where('query_id', $quoteId);
        } else {
            $query->where('customer_id', $customerId);
        }

        $rows = $query->limit(15)->get();
        if ($rows->isEmpty()) {
            return $payload;
        }

        // A newer row can be only the request payload. Keep looking until analysis and conversation are found.
        $storedAnalysis = null;
        $storedConversation = null;
        foreach ($rows as $row) {
            if ($storedAnalysis === null) {
                $storedAnalysis = $this->analysisFromStored($row->ai_analysis) ?: $this->analysisFromStored($row->response);
            }
            if ($storedConversation === null || $storedConversation === '' || $storedConversation === []) {
                $storedConversation = $this->decodeStored($row->conversation);
                if ($storedConversation === null || $storedConversation === '' || $storedConversation === []) {
                    $response = $this->decodeStored($row->response);
                    if (is_array($response)) {
                        $storedConversation = $response['conversation'] ?? $response['conversations'] ?? null;
                    }
                }
            }
            if (is_array($storedAnalysis) && $storedConversation !== null && $storedConversation !== '' && $storedConversation !== []) {
                break;
            }
        }

        if (empty($payload['analysis']) && is_array($storedAnalysis)) {
            $payload['analysis'] = $storedAnalysis;
            $payload['analysis_source'] = 'webhook';
        }
        if ($this->conversationList($payload) === [] && $storedConversation !== null && $storedConversation !== []) {
            $payload['conversations'] = $storedConversation;
            $payload['analysis_source'] = $payload['analysis_source'] ?? 'webhook';
        }

        return $payload;
    }

    /**
     * @param  mixed  $value
     * @return mixed
     */
    protected function decodeStored($value)
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }
        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    /**
     * @param  mixed  $value
     * @return array<string,mixed>|null
     */
    protected function analysisFromStored($value): ?array
    {
        $value = $this->decodeStored($value);
        if (!is_array($value)) {
            return null;
        }
        if (isset($value['analysis']) && is_array($value['analysis'])) {
            return $value['analysis'];
        }
        if (isset($value['ai_analysis'])) {
            return $this->analysisFromStored($value['ai_analysis']);
        }
        if (isset($value['summary']) || isset($value['customer_needs']) || array_key_exists('available', $value)) {
            return $value;
        }

        return null;
    }

    /**
     * Upstream sometimes returns conversations as a channel map, a wrapper
     * object, or only on `timeline`. The modal needs one flat list.
     *
     * @param  array<string,mixed>  $payload
     * @return array<int,array<string,mixed>>
     */
    protected function conversationList(array $payload): array
    {
        $primary = $this->flattenConversations($payload['conversations'] ?? null);
        if ($primary !== []) {
            return $primary;
        }

        foreach (['timeline', 'messages', 'history', 'interactions', 'activities', 'threads', 'chats'] as $key) {
            $list = $this->flattenConversations($payload[$key] ?? null);
            if ($list !== []) {
                return $list;
            }
        }

        foreach (['data', 'result'] as $wrap) {
            if (!isset($payload[$wrap]) || !is_array($payload[$wrap])) {
                continue;
            }
            foreach (['conversations', 'timeline', 'messages', 'history'] as $key) {
                $list = $this->flattenConversations($payload[$wrap][$key] ?? null);
                if ($list !== []) {
                    return $list;
                }
            }
        }

        return [];
    }

    /**
     * @param  mixed  $node
     * @return array<int,array<string,mixed>>
     */
    protected function flattenConversations($node, ?string $channel = null, int $depth = 0): array
    {
        if ($depth > 5 || $node === null || $node === '') {
            return [];
        }
        if (is_string($node)) {
            $decoded = json_decode($node, true);
            return is_array($decoded) ? $this->flattenConversations($decoded, $channel, $depth + 1) : [];
        }
        if (!is_array($node)) {
            return [];
        }

        if (array_is_list($node)) {
            $out = [];
            foreach ($node as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $nested = null;
                foreach (['messages', 'items', 'thread', 'turns', 'conversations'] as $key) {
                    if (isset($item[$key]) && is_array($item[$key]) && array_is_list($item[$key]) && $item[$key] !== []) {
                        $nested = $item[$key];
                        break;
                    }
                }
                if ($nested !== null) {
                    $childChannel = $channel;
                    foreach (['channel', 'type', 'kind'] as $key) {
                        if (!empty($item[$key]) && is_string($item[$key])) {
                            $childChannel = $item[$key];
                            break;
                        }
                    }
                    foreach ($this->flattenConversations($nested, $childChannel, $depth + 1) as $child) {
                        $out[] = $child;
                    }
                    continue;
                }
                $out[] = $this->presentConversation($item, $channel);
            }
            return $out;
        }

        foreach (['items', 'messages', 'records', 'data', 'conversations', 'timeline'] as $key) {
            if (isset($node[$key]) && is_array($node[$key])) {
                $flat = $this->flattenConversations($node[$key], $channel, $depth + 1);
                if ($flat !== []) {
                    return $flat;
                }
            }
        }

        if ($this->looksLikeConversation($node)) {
            return [$this->presentConversation($node, $channel)];
        }

        $out = [];
        foreach ($node as $key => $value) {
            if (!is_array($value)) {
                continue;
            }
            $childChannel = is_string($key) ? $key : $channel;
            foreach ($this->flattenConversations($value, $childChannel, $depth + 1) as $child) {
                $out[] = $child;
            }
        }
        return $out;
    }

    /**
     * @param  array<string,mixed>  $node
     */
    protected function looksLikeConversation(array $node): bool
    {
        foreach (['text', 'content', 'body', 'transcript', 'subject', 'title', 'channel', 'direction', 'type', 'kind'] as $key) {
            if (!empty($node[$key]) && is_string($node[$key])) {
                return true;
            }
        }
        $meta = $node['metadata'] ?? null;
        return is_array($meta) && (!empty($meta['transcript']) || !empty($meta['summary']) || !empty($meta['from']) || !empty($meta['subject']));
    }

    /**
     * @param  array<string,mixed>  $item
     * @return array<string,mixed>
     */
    protected function presentConversation(array $item, ?string $channel = null): array
    {
        $meta = (isset($item['metadata']) && is_array($item['metadata'])) ? $item['metadata'] : [];
        $analysis = (isset($item['aiAnalysis']) && is_array($item['aiAnalysis'])) ? $item['aiAnalysis'] : [];

        if ($channel && empty($item['channel']) && empty($item['type']) && empty($item['kind'])) {
            $item['channel'] = $channel;
        }
        if (empty($item['text']) && empty($item['content']) && empty($item['body'])) {
            $text = $meta['transcript'] ?? $meta['summary'] ?? ($analysis['summary'] ?? null);
            if (is_string($text) && $text !== '') {
                $item['content'] = $text;
            }
        }
        if (empty($item['subject'])) {
            $subject = $item['title'] ?? ($meta['subject'] ?? null);
            if (is_string($subject) && $subject !== '') {
                $item['subject'] = $subject;
            }
        }
        if (empty($item['at'])) {
            $email = (isset($item['email']) && is_array($item['email'])) ? $item['email'] : [];
            $at = $item['timestamp'] ?? $item['created_at'] ?? $item['receivedTime'] ?? $item['received_at']
                ?? $item['sentTime'] ?? $item['sent_at'] ?? $item['sentAt'] ?? $item['date'] ?? $item['time']
                ?? ($meta['receivedTime'] ?? $meta['sentTime'] ?? $meta['timestamp'] ?? $meta['at'] ?? $meta['date'] ?? null)
                ?? ($email['receivedTime'] ?? $email['sentTime'] ?? $email['date'] ?? null);
            if (is_numeric($at)) {
                $n = (float) $at;
                if ($n > 0 && $n < 100000000000) {
                    $n *= 1000;
                }
                $item['at'] = $n > 0 ? gmdate('c', (int) ($n / 1000)) : null;
            } elseif (is_string($at) && $at !== '') {
                $item['at'] = $at;
            }
        }
        if (empty($item['from']) && !empty($meta['from']) && is_string($meta['from'])) {
            $item['from'] = $meta['from'];
        }
        if (empty($item['to']) && !empty($meta['to']) && is_string($meta['to'])) {
            $item['to'] = $meta['to'];
        }
        if (empty($item['recording_url']) && !empty($meta['recordingUrl']) && is_string($meta['recordingUrl'])) {
            $item['recording_url'] = $meta['recordingUrl'];
        }
        if (empty($item['direction']) && !empty($meta['direction']) && is_string($meta['direction'])) {
            $item['direction'] = $meta['direction'];
        }

        return $item;
    }

    protected function customerLogFolder(string $zohoId): string
    {
        $company = (string) (Customer::query()->where('zoho_ref_id', $zohoId)->value('company_name') ?: 'unknown');
        $company = preg_replace('/[\\\\\/\:\*\?\"\<\>\|]+/', '-', $company);
        $company = trim(preg_replace('/\s+/', ' ', $company));
        if ($company === '' || $company === '.' || $company === '..') {
            $company = 'unknown';
        }

        return $company . '-' . $zohoId;
    }

    /**
     * storage/app/public/customer-360-logs/{company}-{zoho_ref_id}/{Y-m-d H-i-s}.json
     * Colons are illegal in Windows file names, so the time uses hyphens.
     *
     * @param  array<string,mixed>  $requestBody
     * @param  \Illuminate\Http\Client\Response|null  $response
     */
    protected function writeCustomer360Log(string $endpoint, array $requestBody, $response, ?string $error = null): void
    {
        try {
            $decoded = $response ? $response->json() : null;
            $record = [
                'logged_at' => now()->toDateTimeString(),
                'endpoint' => $endpoint,
                'request' => $requestBody,
                'response' => [
                    'status' => $response ? $response->status() : null,
                    'body' => is_array($decoded) ? $decoded : ($response ? $response->body() : null),
                ],
            ];
            if ($error !== null) {
                $record['error'] = $error;
            }

            $dir = 'customer-360-logs/' . $this->logFolderName;
            $base = now()->format('Y-m-d H-i-s');
            $relative = $dir . '/' . $base . '.json';
            $n = 2;
            while (Storage::disk('public')->exists($relative)) {
                $relative = $dir . '/' . $base . '-' . $n . '.json';
                $n++;
            }

            Storage::disk('public')->put($relative, json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable $e) {
            // Logging must not fail the Customer 360 request.
        }
    }

    /**
     * Build lean quote + projects payload for Customer 360 context.
     * "projects" = quote line items (order_Detail). Linked ERP Project included separately.
     *
     * @return array<string,mixed>|null
     */
    protected function buildQuoteContext(int $quoteId, string $zohoId): ?array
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

        // Avoid heavy model appends on line items.
        $details = $quote->order_Detail ?: collect();
        $details->each(function ($detail) {
            if (method_exists($detail, 'setAppends')) {
                $detail->setAppends([]);
            }
        });

        $projects = $details->map(function ($detail) {
            $selected_tiers = json_decode($detail->selected_tier) ?? [1,2,3];
            $sku_names = json_decode($detail->sku_name);
            $sku_qty_tiers = [1 => json_decode($detail->sku_qty1), 2 => json_decode($detail->sku_qty2), 3 => json_decode($detail->sku_qty3)];
            
            $skus = [];
            for ($i = 0; $i < count($sku_names); $i++) {
                $tiers = [];
                foreach ($selected_tiers as $tier) {
                    $tiers[$tier] = $sku_qty_tiers[$tier][$i];
                }
                $skus[] = [
                    'name' => $sku_names[$i],
                    'tiers' => $tiers,
                ];
            }
            return [
                'id' => (int) $detail->id,
                'job_name' => $detail->job_name,
                'category' => $detail->category->name,
                'product' => $detail->usOrderdelImg->img_name,
                'material' => $detail->material->product_name,
                'dimension' => json_decode($detail->dimension),
                'skus' => $skus,

                // 'selected_tier' => json_decode($detail->selected_tier) ?? [1,2,3],
                // 'sku_name' => $this->decodeJsonOrValue($detail->sku_name),
                // 'sku_qty' => $this->decodeJsonOrValue($detail->sku_qty),
                // 'sku_qty1' => $this->decodeJsonOrValue($detail->sku_qty1),
                // 'sku_qty2' => $this->decodeJsonOrValue($detail->sku_qty2),
                // 'sku_qty3' => $this->decodeJsonOrValue($detail->sku_qty3),
                // 'price1' => $detail->price1,
                // 'price2' => $detail->price2,
                // 'price3' => $detail->price3,
                // 'unit_cost1' => $detail->unit_cost1,
                // 'unit_cost2' => $detail->unit_cost2,
                // 'unit_cost3' => $detail->unit_cost3,
                'area' => $detail->area,
                'special_requirement' => $detail->special_requirement,
            ];
        })->values()->all();

        return [
            'quote' => [
                'id' => (int) $quote->id,
                'order_ref' => $quote->order_ref,
                // 'ref_order_id' => $quote->ref_order_id,
                // 'customer_id' => (int) $quote->customer_id,
                // 'customer_name' => optional($quote->customer)->company_name,
                // 'customer_zoho_ref_id' => $customerZoho,
                // 'sale_representative_id' => (int) $quote->sale_representative_id,
                'sale_representative_name' => optional($quote->sale_represent)->name,
                'status_order' => $quote->status_order,
                // 'status_name' => $quote->status_name,
                'job_date' => optional($quote->job_date)->format('Y-m-d') ?? $quote->job_date,
                'quote_date' => optional($quote->quote_date)->toDateTimeString(),
                'query_project_name' => $quote->query_project_name,
                // 'project_id' => $quote->project_id,
                // 'additional_tags' => $this->decodeJsonOrValue($quote->additional_tags),
                // 'tag_names' => $this->decodeJsonOrValue($quote->tag_names),
                // 'lead_source' => $quote->lead_source,
                // 'lead_source_name' => optional($quote->leadSource)->display_value
                //     ?: optional($quote->leadSource)->actual_value,
                // 'sample' => (int) ($quote->sample ?? 0),
                // 'updated_at' => optional($quote->updated_at)->toDateTimeString(),
            ],
            'projects' => $projects,
        ];
    }

    /**
     * @param  mixed  $value
     * @return mixed
     */
    protected function decodeJsonOrValue($value)
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }
        $decoded = json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    /**
     * @return array{0:\Illuminate\Http\Client\PendingRequest,1:string}
     */
    protected function makeClientAndEndpoint(bool $forceLogin = false): array
    {
        $apiKey = trim((string) (config('services.zoho_ai.key') ?: ''));
        $baseUrl = rtrim((string) (
            config('services.zoho_ai.url')
            ?: preg_replace('#/api$#', '', (string) config('services.crm_ai.base_url'))
            ?: 'https://zoho-ai-backend.vercel.app'
        ), '/');
        $endpoint = $baseUrl . '/api/erp/customer-360';

        // Analysis + conversation fetch can exceed 60s on heavy customers.
        $timeout = 120;

        if ($apiKey !== '') {
            return [
                Http::withHeaders(['X-Api-Key' => $apiKey])->timeout($timeout)->acceptJson(),
                $endpoint,
            ];
        }

        $token = $this->crmAiBearerToken($forceLogin);
        if ($token === '') {
            throw new \RuntimeException('Customer 360 auth is not configured (set ZOHO_AI_ERP_API_KEY or CRM_AI credentials).');
        }

        return [
            Http::withToken($token)->timeout($timeout)->acceptJson(),
            $endpoint,
        ];
    }

    protected function crmAiBearerToken(bool $force = false): string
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
}
