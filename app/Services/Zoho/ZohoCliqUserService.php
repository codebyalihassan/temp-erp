<?php

namespace App\Services\Zoho;

use App\Models\CliqUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class ZohoCliqUserService
{
    protected ZohoAuthService $zohoAuthService;

    public function __construct(ZohoAuthService $zohoAuthService)
    {
        $this->zohoAuthService = $zohoAuthService;
    }

    public function fetchAllUsersFromApi(): array
    {
        $tokenResponse = $this->zohoAuthService->getAccessToken();
        if (($tokenResponse['status'] ?? '') !== 'success') {
            return [
                'status' => 'error',
                'message' => $tokenResponse['message'] ?? 'Unable to get Zoho access token.',
                'users' => [],
            ];
        }

        $token = $tokenResponse['token'];
        $baseUrl = rtrim(config('zoho_cliq.api_base_url', 'https://cliq.zoho.com/api/v2'), '/');
        $endpoint = ltrim(config('zoho_cliq.users_endpoint', '/users'), '/');
        $limit = max(1, (int) config('zoho_cliq.users_per_page', 300));
        $timeout = (int) config('zoho_cliq.request_timeout', 60);

        $allUsers = [];
        $nextToken = null;
        $page = 0;

        do {
            $page++;
            $query = ['limit' => $limit];
            if (!empty($nextToken)) {
                $query['next_token'] = $nextToken;
            }

            $response = Http::timeout($timeout)
                ->withHeaders([
                    'Authorization' => 'Zoho-oauthtoken ' . $token,
                    'Accept' => 'application/json',
                ])
                ->get("{$baseUrl}/{$endpoint}", $query);

            if (!$response->successful()) {
                $body = $response->json();

                return [
                    'status' => 'error',
                    'message' => $body['message'] ?? ('Cliq users API failed with HTTP ' . $response->status()),
                    'users' => $allUsers,
                ];
            }

            $body = $response->json();
            $batch = $body['data'] ?? $body['users'] ?? [];

            if (!is_array($batch)) {
                if (is_array($body) && isset($body[0]['email_id'])) {
                    $batch = $body;
                } else {
                    $batch = [];
                }
            }

            $allUsers = array_merge($allUsers, $batch);
            $nextToken = !empty($body['has_more']) ? ($body['next_token'] ?? null) : null;
        } while (!empty($nextToken) && $page < 100);

        return [
            'status' => 'success',
            'message' => 'Cliq users fetched successfully.',
            'users' => $allUsers,
        ];
    }

    public function syncUsers(): array
    {
        $fetchResult = $this->fetchAllUsersFromApi();
        if (($fetchResult['status'] ?? '') !== 'success') {
            return $fetchResult;
        }

        $remoteUsers = $fetchResult['users'] ?? [];
        $stats = [
            'total_remote' => count($remoteUsers),
            'created' => 0,
            'updated' => 0,
            'linked' => 0,
            'unlinked' => 0,
        ];

        $syncedEmails = [];

        DB::transaction(function () use ($remoteUsers, &$stats, &$syncedEmails) {
            foreach ($remoteUsers as $remoteUser) {
                if (!is_array($remoteUser)) {
                    continue;
                }

                $emailId = trim((string) ($remoteUser['email_id'] ?? ''));
                if ($emailId === '') {
                    continue;
                }

                $syncedEmails[] = strtolower($emailId);
                $erpUser = User::withoutGlobalScopes()
                    ->whereRaw('LOWER(email) = ?', [strtolower($emailId)])
                    ->first();

                $payload = [
                    'zuid' => $remoteUser['zuid'] ?? null,
                    'zoid' => $remoteUser['zoid'] ?? null,
                    'display_name' => trim((string) ($remoteUser['display_name'] ?? '')),
                    'name' => trim((string) ($remoteUser['name'] ?? '')),
                    'organization_id' => $remoteUser['organization_id'] ?? null,
                    'user_type' => $remoteUser['user_type'] ?? null,
                    'cliq_user_id' => $remoteUser['id'] ?? ($remoteUser['zuid'] ?? null),
                    'user_id' => @$erpUser->id,
                    'last_synced_at' => now(),
                ];

                $cliqUser = CliqUser::whereRaw('LOWER(email_id) = ?', [strtolower($emailId)])->first();
                if ($cliqUser) {
                    $cliqUser->fill(array_merge($payload, ['email_id' => $emailId]));
                    $cliqUser->save();
                    $stats['updated']++;
                } else {
                    CliqUser::create(array_merge($payload, ['email_id' => $emailId]));
                    $stats['created']++;
                }

                if ($erpUser) {
                    $stats['linked']++;
                    if (Schema::hasColumn('users', 'cliq_id')) {
                        $cliqId = $remoteUser['id'] ?? $remoteUser['zuid'] ?? null;
                        if ($cliqId && $erpUser->cliq_id !== $cliqId) {
                            $erpUser->cliq_id = $cliqId;
                            $erpUser->save();
                        }
                    }
                } else {
                    $stats['unlinked']++;
                }
            }
        });

        return [
            'status' => 'success',
            'message' => 'Cliq users synced successfully.',
            'stats' => $stats,
        ];
    }
}
