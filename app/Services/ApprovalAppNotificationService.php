<?php

namespace App\Services;

use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ApprovalAppNotificationService
{
    /**
     * Push a notification to the mobile approval app (server-to-server webhook).
     *
     * @param  array  $target  One of: ['emails'=>[]], ['role'=>'admin|manager|employee'], ['all'=>true]
     * @return array{success:bool,sent?:int,message?:string,error?:string,response?:mixed}
     */
    public static function send(string $title, string $body, array $target, array $data = []): array
    {
        $url = config('services.approval_app.notification_url');
        $apiKey = config('services.approval_app.api_key');

        if (!$url || !$apiKey) {
            return ['success' => false, 'error' => 'Approval app notification is not configured'];
        }

        if ($title === '' || $body === '') {
            return ['success' => false, 'error' => 'title and body are required'];
        }

        $hasEmails = !empty($target['emails']) && is_array($target['emails']);
        $hasRole = !empty($target['role']);
        $hasAll = array_key_exists('all', $target) && $target['all'] === true;
        if ((int) $hasEmails + (int) $hasRole + (int) $hasAll !== 1) {
            return ['success' => false, 'error' => 'target must specify emails, role, or all'];
        }

        $payload = [
            'title' => $title,
            'body' => $body,
            'data' => $data ?: new \stdClass(),
            'target' => $target,
        ];

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'X-API-Key' => $apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post($url, $payload);

            $json = $response->json();
            if (!$response->successful()) {
                Log::warning('Approval app notification failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'payload' => $payload,
                ]);

                return [
                    'success' => false,
                    'error' => is_array($json) ? ($json['error'] ?? $response->body()) : $response->body(),
                    'response' => $json,
                ];
            }

            return [
                'success' => (bool) ($json['success'] ?? true),
                'sent' => (int) ($json['sent'] ?? 0),
                'message' => $json['message'] ?? null,
                'response' => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('Approval app notification exception: ' . $e->getMessage(), [
                'payload' => $payload,
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Path only (no domain / mobiletoken) — mobile app appends ?mobiletoken=...
     */
    public static function quoteDeepLinkPath($quoteId): string
    {
        return '/us-customer-order-latests-mobile/calculate-price/' . (int) $quoteId;
    }

    /**
     * Quote/RFQ mobile push.
     * Active events (for now): pending_supervisor | pending_ceo
     * Other events kept for later use but not wired from observers.
     */
    public static function notifyQuote($orderTaking, string $event = 'pending_supervisor', array $extra = []): array
    {
        if (!$orderTaking || empty($orderTaking->id)) {
            return ['success' => false, 'error' => 'Quote not found'];
        }

        $ref = $orderTaking->order_ref ?? ($orderTaking->ref_order_id ?? $orderTaking->id);
        $company = optional($orderTaking->customer)->company_name
            ?? optional($orderTaking->customer()->first())->company_name
            ?? 'Customer';
        $requestedBy = optional(Auth::user())->name ?? 'System';
        $path = self::quoteDeepLinkPath($orderTaking->id);

        $roleSupervisor = config('services.approval_app.role_pending_supervisor', 'admin');
        $roleCeo = config('services.approval_app.role_pending_ceo', 'admin');

        switch ($event) {
            case 'pending_supervisor':
                $title = 'Pending Supervisor';
                $body = "{$company} — {$ref} needs pricing (Pending Supervisor)";
                // Native RFQ Price Calculator screen in Biztek Approvals app
                $data = [
                    'screen' => 'RfqCalculatePrice',
                    'id' => (string) $orderTaking->id,
                    'path' => $path,
                    'status' => 2,
                ];
                $target = ['role' => $roleSupervisor];
                break;

            case 'pending_ceo':
                $title = 'Pending CEO';
                $body = "{$company} — {$ref} is ready for CEO approval";
                $data = [
                    'screen' => 'RfqCalculatePrice',
                    'id' => (string) $orderTaking->id,
                    'path' => $path,
                    'status' => 3,
                ];
                $target = ['role' => $roleCeo];
                break;

            case 'quote_created':
                $title = 'Quote created';
                $body = "{$company} — {$ref} quote is ready";
                $data = [
                    'screen' => 'RfqCalculatePrice',
                    'id' => (string) $orderTaking->id,
                    'path' => $path,
                ];
                $saleEmail = optional($orderTaking->sale_represent)->email
                    ?? optional(User::find($orderTaking->sale_representative_id))->email;
                $target = $saleEmail
                    ? ['emails' => [$saleEmail]]
                    : ['role' => 'admin'];
                break;

            case 'approval_request':
                $statusName = $extra['status_name'] ?? 'Approval required';
                $title = 'Quote approval request';
                $body = "{$statusName}: {$ref} — requested by {$requestedBy}";
                $data = [
                    'screen' => 'RfqCalculatePrice',
                    'id' => (string) $orderTaking->id,
                    'path' => $path,
                ];
                $target = ['role' => 'admin'];
                break;

            case 'new_rfq':
            default:
                $title = 'New RFQ submitted';
                $body = "{$company} requested a quote ({$ref})";
                $data = [
                    'screen' => 'RfqBrowse',
                    'id' => (string) $orderTaking->id,
                    'path' => $path,
                ];
                $target = ['role' => 'admin'];
                break;
        }

        if (!empty($extra['target']) && is_array($extra['target'])) {
            $target = $extra['target'];
        }
        if (!empty($extra['data']) && is_array($extra['data'])) {
            $data = array_merge($data, $extra['data']);
        }

        // Pending Supervisor: notify manager + admin (API allows one role per request)
        if ($event === 'pending_supervisor' && empty($extra['target'])) {
            $roles = array_values(array_unique(array_filter([$roleSupervisor, 'admin'])));
            $combined = ['success' => true, 'sent' => 0, 'results' => []];
            foreach ($roles as $role) {
                $result = self::send($title, $body, ['role' => $role], $data);
                $combined['results'][$role] = $result;
                $combined['sent'] += (int) ($result['sent'] ?? 0);
                if (empty($result['success'])) {
                    $combined['success'] = false;
                    $combined['error'] = $result['error'] ?? ($combined['error'] ?? null);
                }
            }

            return $combined;
        }

        return self::send($title, $body, $target, $data);
    }

    /**
     * Notify when a query PendingApproval is opened (status = 0).
     * Currently disabled — only pending_supervisor / pending_ceo are active.
     */
    public static function notifyQuoteApprovalRequest($pendingApproval): array
    {
        return ['success' => false, 'error' => 'Approval-request push is disabled for now'];
    }
}
