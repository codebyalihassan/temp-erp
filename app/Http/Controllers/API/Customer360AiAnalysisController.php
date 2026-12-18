<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Customer360AiAnalysis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Customer360AiAnalysisController extends Controller
{
    /**
     * Webhook: save one quote analysis, or many quotes in one request.
     *
     * Single:
     * { "customer_id": 1, "query_id": 2, "ai_analysis": {}, "conversation": {} }
     *
     * Many:
     * [ { ... }, { ... } ]
     * or { "quotes": [ { ... }, { ... } ] }
     */
    public function store(Request $request)
    {
        //log in seperate file
        \Log::channel('customer360aianalysis')->info('Customer 360 AI analysis webhook request received', ['request' => $request->all()]);
        $items = $this->itemsFromRequest($request);
        if ($items === null) {
            return response()->json([
                'success' => false,
                'message' => 'Send one quote object, an array of quotes, or { "quotes": [] }.',
            ], 422);
        }

        $saved = [];
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($items as $index => $item) {
                if (!is_array($item)) {
                    $errors[] = ['index' => $index, 'message' => 'Each quote must be an object.'];
                    continue;
                }

                $queryId = $item['query_id'] ?? null;
                $customerId = $item['customer_id'] ?? null;
                if ($queryId !== null && !is_numeric($queryId)) {
                    $errors[] = ['index' => $index, 'message' => 'query_id must be an integer.'];
                    continue;
                }
                if ($customerId !== null && !is_numeric($customerId)) {
                    $errors[] = ['index' => $index, 'message' => 'customer_id must be an integer.'];
                    continue;
                }
                if (!array_key_exists('ai_analysis', $item) && !array_key_exists('response', $item)) {
                    $errors[] = ['index' => $index, 'message' => 'ai_analysis is required.'];
                    continue;
                }

                $responsePayload = $item['response'] ?? null;
                $analysis = $item['ai_analysis'] ?? null;
                $conversation = $item['conversation'] ?? $item['conversations'] ?? null;
                $requestPayload = $item['payload'] ?? $item['erp_quote'] ?? null;
                if ($analysis === null && is_array($responsePayload)) {
                    $analysis = $responsePayload['ai_analysis'] ?? $responsePayload['analysis'] ?? null;
                }
                if ($conversation === null && is_array($responsePayload)) {
                    $conversation = $responsePayload['conversation'] ?? $responsePayload['conversations'] ?? null;
                }

                $saved[] = $this->saveOnPayloadRow(
                    $queryId !== null ? (int) $queryId : null,
                    $customerId !== null ? (int) $customerId : null,
                    $requestPayload,
                    $analysis,
                    $conversation,
                    $responsePayload ?? $item
                );
            }

            if ($saved === [] ) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'No quotes were saved.',
                    'errors' => $errors,
                ], 422);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to save Customer 360 AI analysis.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => count($saved) . ' quote analysis record(s) saved.',
            'saved' => count($saved),
            'failed' => count($errors),
            'data' => $saved,
            'errors' => $errors,
        ], $errors === [] ? 200 : 207);
    }

    /**
     * Write the AI result onto the row that already stored the outbound payload.
     *
     * @param  mixed  $requestPayload
     * @param  mixed  $analysis
     * @param  mixed  $conversation
     * @param  mixed  $response
     */
    protected function saveOnPayloadRow(?int $queryId, ?int $customerId, $requestPayload, $analysis, $conversation, $response): Customer360AiAnalysis
    {
        Customer360AiAnalysis::ensurePayloadColumn();

        $row = $this->payloadRow($queryId, $customerId);
        $attributes = [
            'ai_analysis' => $this->encodeJson($analysis),
            'conversation' => $this->encodeJson($conversation),
            'response' => $this->encodeJson($response),
        ];
        if ($queryId !== null) {
            $attributes['query_id'] = $queryId;
        }
        if ($customerId !== null) {
            $attributes['customer_id'] = $customerId;
        }

        if ($row) {
            if ($row->payload === null || $row->payload === '') {
                $attributes['payload'] = $this->encodeJson($requestPayload);
            }
            $row->fill($attributes);
            $row->save();

            return $row;
        }

        $attributes['payload'] = $this->encodeJson($requestPayload);

        return Customer360AiAnalysis::create($attributes);
    }

    protected function payloadRow(?int $queryId, ?int $customerId): ?Customer360AiAnalysis
    {
        if ($queryId === null && $customerId === null) {
            return null;
        }

        $base = Customer360AiAnalysis::query()->orderByDesc('id');
        if ($queryId !== null) {
            $base->where('query_id', $queryId);
        } else {
            $base->where('customer_id', $customerId);
        }

        $waiting = (clone $base)
            ->whereNotNull('payload')
            ->where('payload', '!=', '')
            ->where(function ($q) {
                $q->whereNull('ai_analysis')->orWhere('ai_analysis', '');
            })
            ->first();
        if ($waiting) {
            return $waiting;
        }

        return (clone $base)
            ->whereNotNull('payload')
            ->where('payload', '!=', '')
            ->first();
    }

    /**
     * @return array<int, mixed>|null
     */
    protected function itemsFromRequest(Request $request): ?array
    {
        $body = $request->json()->all();
        if ($body === []) {
            $body = $request->all();
        }

        if (isset($body['quotes']) && is_array($body['quotes'])) {
            return array_values($body['quotes']);
        }

        if (array_is_list($body)) {
            return $body;
        }

        if (isset($body['query_id']) || isset($body['customer_id']) || isset($body['ai_analysis']) || isset($body['response']) || isset($body['conversation']) || isset($body['conversations'])) {
            return [$body];
        }

        return null;
    }

    /**
     * @param  mixed  $value
     */
    protected function encodeJson($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value)) {
            return $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
