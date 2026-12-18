<?php

namespace App\Services;

use App\Models\ErpDevice;
use App\Models\ErpLoginSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DeviceTrackingService
{
    public const SESSION_STASH_KEY = 'erp_pending_device_payload';
    public const ACTIVITY_THROTTLE_SECONDS = 180;

    /**
     * Normalize and sanitize client-supplied browser/device payload.
     */
    public function normalizeDeviceData($raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($raw)) {
            $raw = [];
        }

        $uuid = $this->sanitizeUuid($raw['erp_device_uuid'] ?? ($raw['device_uuid'] ?? null));

        $data = [
            'device_uuid' => $uuid,
            'device_name' => $this->nullableString($raw['device_name'] ?? null, 191),
            'browser_name' => $this->nullableString($raw['browser_name'] ?? null, 100),
            'browser_version' => $this->nullableString($raw['browser_version'] ?? null, 100),
            'user_agent' => $this->nullableString($raw['user_agent'] ?? null, 2000),
            'user_agent_data' => $this->nullableArray($raw['user_agent_data'] ?? null),
            'user_agent_brands' => $this->nullableArray($raw['user_agent_brands'] ?? null),
            'user_agent_mobile' => $this->nullableBool($raw['user_agent_mobile'] ?? null),
            'os_name' => $this->nullableString($raw['os_name'] ?? null, 100),
            'os_version' => $this->nullableString($raw['os_version'] ?? null, 100),
            'platform' => $this->nullableString($raw['platform'] ?? null, 100),
            'architecture' => $this->nullableString($raw['architecture'] ?? null, 100),
            'hardware_concurrency' => $this->nullableInt($raw['hardware_concurrency'] ?? null, 0, 512),
            'device_memory' => $this->nullableFloat($raw['device_memory'] ?? null, 0, 1024),
            'max_touch_points' => $this->nullableInt($raw['max_touch_points'] ?? null, 0, 64),
            'screen_width' => $this->nullableInt($raw['screen_width'] ?? null, 0, 20000),
            'screen_height' => $this->nullableInt($raw['screen_height'] ?? null, 0, 20000),
            'screen_avail_width' => $this->nullableInt($raw['screen_avail_width'] ?? null, 0, 20000),
            'screen_avail_height' => $this->nullableInt($raw['screen_avail_height'] ?? null, 0, 20000),
            'screen_color_depth' => $this->nullableInt($raw['screen_color_depth'] ?? null, 0, 64),
            'screen_pixel_depth' => $this->nullableInt($raw['screen_pixel_depth'] ?? null, 0, 64),
            'device_pixel_ratio' => $this->nullableFloat($raw['device_pixel_ratio'] ?? null, 0, 16),
            'language' => $this->nullableString($raw['language'] ?? null, 50),
            'languages' => $this->nullableArray($raw['languages'] ?? null),
            'timezone' => $this->nullableString($raw['timezone'] ?? null, 100),
            'timezone_offset' => $this->nullableInt($raw['timezone_offset'] ?? null, -1440, 1440),
            'cookie_enabled' => $this->nullableBool($raw['cookie_enabled'] ?? null),
            'online_status' => $this->nullableBool($raw['online_status'] ?? null),
            'do_not_track' => $this->nullableString($raw['do_not_track'] ?? null, 20),
            'touch_support' => $this->nullableBool($raw['touch_support'] ?? null),
            'pdf_viewer_enabled' => $this->nullableBool($raw['pdf_viewer_enabled'] ?? null),
            'local_storage_available' => $this->nullableBool($raw['local_storage_available'] ?? null),
            'session_storage_available' => $this->nullableBool($raw['session_storage_available'] ?? null),
            'webgl_available' => $this->nullableBool($raw['webgl_available'] ?? null),
            'webgl_renderer' => $this->nullableString($raw['webgl_renderer'] ?? null, 191),
            'webgl_vendor' => $this->nullableString($raw['webgl_vendor'] ?? null, 191),
        ];

        $data['device_signature'] = $this->buildDeviceSignature($data);

        return $data;
    }

    public function extractDevicePayloadFromRequest(Request $request)
    {
        $payload = $request->input('device_payload');

        if ($payload === null && $request->has('erp_device_uuid')) {
            $payload = $request->all();
        }

        return $this->normalizeDeviceData($payload);
    }

    public function stashDevicePayload(Request $request): array
    {
        $data = $this->extractDevicePayloadFromRequest($request);
        $request->session()->put(self::SESSION_STASH_KEY, $data);

        return $data;
    }

    public function pullStashedDevicePayload(Request $request): array
    {
        $data = $request->session()->pull(self::SESSION_STASH_KEY, []);

        return $this->normalizeDeviceData(is_array($data) ? $data : []);
    }

    public function registerDevice(Request $request, array $deviceData = []): ?ErpDevice
    {
        if (!$this->tablesReady()) {
            return null;
        }

        $normalized = $this->normalizeDeviceData($deviceData ?: $this->extractDevicePayloadFromRequest($request));

        if (empty($normalized['user_agent'])) {
            $normalized['user_agent'] = $this->nullableString($request->userAgent(), 2000);
        }

        if (empty($normalized['device_uuid'])) {
            $normalized['device_uuid'] = (string) Str::uuid();
        }

        $now = now();

        return DB::transaction(function () use ($normalized, $now) {
            $device = ErpDevice::query()
                ->where('device_uuid', $normalized['device_uuid'])
                ->first();

            if (!$device) {
                $attributes = $normalized;
                $attributes['first_seen_at'] = $now;
                $attributes['last_seen_at'] = $now;

                return ErpDevice::create($attributes);
            }

            $changes = $this->detectChanges($device, $normalized);
            $update = array_merge($normalized, [
                'last_seen_at' => $now,
            ]);

            if (!empty($changes)) {
                $update['last_change_meta'] = [
                    'changed_at' => $now->toDateTimeString(),
                    'changes' => $changes,
                ];
            }

            $device->fill($update);
            $device->save();

            return $device->fresh();
        });
    }

    public function recordLogin(User $user, Request $request, string $loginMethod = ErpLoginSession::METHOD_PASSWORD, array $deviceData = []): ?ErpLoginSession
    {
        if (!$this->tablesReady()) {
            return null;
        }

        $method = in_array($loginMethod, [ErpLoginSession::METHOD_PASSWORD, ErpLoginSession::METHOD_ZOHO], true)
            ? $loginMethod
            : ErpLoginSession::METHOD_PASSWORD;

        $device = $this->registerDevice($request, $deviceData);
        $sessionId = $request->session()->getId();
        $now = now();

        return ErpLoginSession::create([
            'user_id' => $user->id,
            'device_id' => $device ? $device->id : null,
            'session_id' => $sessionId,
            'login_method' => $method,
            'ip_address' => $request->ip(),
            'user_agent' => $this->nullableString($request->userAgent(), 2000),
            'login_at' => $now,
            'last_activity_at' => $now,
            'status' => ErpLoginSession::STATUS_ACTIVE,
        ]);
    }

    public function recordLogout(?string $sessionId = null): ?ErpLoginSession
    {
        if (!$this->tablesReady()) {
            return null;
        }

        $sessionId = $sessionId ?: (session()->getId() ?: null);
        if (!$sessionId) {
            return null;
        }

        $loginSession = ErpLoginSession::query()
            ->where('session_id', $sessionId)
            ->where('status', ErpLoginSession::STATUS_ACTIVE)
            ->orderByDesc('id')
            ->first();

        if (!$loginSession) {
            return null;
        }

        $loginSession->logout_at = now();
        $loginSession->status = ErpLoginSession::STATUS_LOGGED_OUT;
        $loginSession->save();

        return $loginSession;
    }

    public function updateActivity(Request $request, bool $force = false): void
    {
        if (!$this->tablesReady() || !auth()->check()) {
            return;
        }

        $sessionId = $request->session()->getId();
        if (!$sessionId) {
            return;
        }

        $cacheKey = 'erp_device_activity:' . $sessionId;
        if (!$force && Cache::has($cacheKey)) {
            return;
        }

        Cache::put($cacheKey, 1, self::ACTIVITY_THROTTLE_SECONDS);

        $loginSession = ErpLoginSession::query()
            ->where('session_id', $sessionId)
            ->where('status', ErpLoginSession::STATUS_ACTIVE)
            ->orderByDesc('id')
            ->first();

        if (!$loginSession) {
            return;
        }

        $now = now();
        $loginSession->last_activity_at = $now;
        $loginSession->save();

        if ($loginSession->device_id) {
            ErpDevice::query()
                ->where('id', $loginSession->device_id)
                ->update(['last_seen_at' => $now]);
        }
    }

    public function detectChanges(ErpDevice $device, array $incoming): array
    {
        $watched = [
            'browser_name',
            'platform',
            'architecture',
            'timezone',
            'os_name',
            'language',
        ];

        $changes = [];

        foreach ($watched as $field) {
            $old = $device->{$field};
            $new = $incoming[$field] ?? null;

            if ($this->valuesDiffer($old, $new)) {
                $changes[$field] = [
                    'from' => $old,
                    'to' => $new,
                ];
            }
        }

        $oldSig = $device->device_signature;
        $newSig = $incoming['device_signature'] ?? null;
        if ($oldSig && $newSig && $oldSig !== $newSig && count($changes) === 0) {
            // Signature drift without major identity fields — screen/DPR etc.
            $changes['device_signature'] = [
                'from' => $oldSig,
                'to' => $newSig,
            ];
        }

        return $changes;
    }

    public function buildDeviceSignature(array $data): string
    {
        $parts = [
            strtolower((string) ($data['browser_name'] ?? '')),
            strtolower((string) ($data['platform'] ?? '')),
            strtolower((string) ($data['architecture'] ?? '')),
            (string) ($data['screen_width'] ?? ''),
            (string) ($data['screen_height'] ?? ''),
            (string) ($data['device_pixel_ratio'] ?? ''),
            (string) ($data['hardware_concurrency'] ?? ''),
            strtolower((string) ($data['timezone'] ?? '')),
            strtolower((string) ($data['language'] ?? '')),
        ];

        return hash('sha256', implode('|', $parts));
    }

    private function tablesReady(): bool
    {
        static $ready = null;

        if ($ready !== null) {
            return $ready;
        }

        try {
            $ready = Schema::hasTable('erp_devices') && Schema::hasTable('erp_login_sessions');
        } catch (\Throwable $e) {
            $ready = false;
        }

        return $ready;
    }

    private function sanitizeUuid($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (!preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $value)) {
            return null;
        }

        return strtolower($value);
    }

    private function nullableString($value, int $max): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (mb_strlen($value) > $max) {
            $value = mb_substr($value, 0, $max);
        }

        return $value;
    }

    private function nullableArray($value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : null;
        }

        return is_array($value) ? $value : null;
    }

    private function nullableBool($value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtolower(trim((string) $value));
        if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
            return true;
        }
        if (in_array($normalized, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }

        return null;
    }

    private function nullableInt($value, int $min, int $max): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_numeric($value)) {
            return null;
        }

        $int = (int) $value;
        if ($int < $min || $int > $max) {
            return null;
        }

        return $int;
    }

    private function nullableFloat($value, float $min, float $max): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_numeric($value)) {
            return null;
        }

        $float = (float) $value;
        if ($float < $min || $float > $max) {
            return null;
        }

        return $float;
    }

    private function valuesDiffer($old, $new): bool
    {
        if ($old === null || $new === null || $old === '' || $new === '') {
            return false;
        }

        return strcasecmp((string) $old, (string) $new) !== 0;
    }
}
