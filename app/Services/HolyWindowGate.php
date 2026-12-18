<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * One-shot server gate for the daily holy-book iframe.
 * Evaluated on page render only — no client polling.
 *
 * Required: authenticated user with users.holy_screen = 1
 * + PKT time window. IP allowlist is optional (only if configured).
 */
class HolyWindowGate
{
    /**
     * @return array{
     *   embed: bool,
     *   show_now: bool,
     *   url: string|null,
     *   client_ip: string,
     *   ip_allowed: bool,
     *   holy_screen: bool,
     *   timezone: string,
     *   server_unix: int,
     *   start_unix: int,
     *   ends_unix: int,
     *   remaining_seconds: int,
     *   seconds_until_start: int,
     *   server_now_pkt: string,
     *   window_start_pkt: string,
     *   window_end_pkt: string
     * }
     */
    public static function state(?Request $request = null): array
    {
        $request = $request ?: request();
        $clientIp = self::resolveClientIp($request);

        $empty = [
            'embed' => false,
            'show_now' => false,
            'url' => null,
            'client_ip' => $clientIp,
            'ip_allowed' => false,
            'holy_screen' => false,
            'timezone' => (string) config('holy_window.timezone', 'Asia/Karachi'),
            'server_unix' => time(),
            'start_unix' => 0,
            'ends_unix' => 0,
            'remaining_seconds' => 0,
            'seconds_until_start' => 0,
            'server_now_pkt' => '',
            'window_start_pkt' => '',
            'window_end_pkt' => '',
        ];

        if (!auth()->check()) {
            return $empty;
        }

        $user = auth()->user();
        $holyScreen = false;
        if ($user && Schema::hasColumn('users', 'holy_screen')) {
            $holyScreen = (bool) ($user->holy_screen ?? false);
        }
        $empty['holy_screen'] = $holyScreen;

        if (!$holyScreen) {
            return $empty;
        }

        if (!(bool) config('holy_window.enabled', true)) {
            return $empty;
        }

        $url = trim((string) config('holy_window.url', ''));
        if ($url === '') {
            return $empty;
        }

        $allowedIps = config('holy_window.allowed_ips', []);
        if (!is_array($allowedIps)) {
            $allowedIps = [];
        }

        // IP allowlist is optional. If empty, any IP is fine when holy_screen=1.
        $ipAllowed = empty($allowedIps) ? true : self::ipIsAllowed($clientIp, $allowedIps);
        $empty['ip_allowed'] = $ipAllowed;
        if (!$ipAllowed) {
            return $empty;
        }

        $timezone = (string) config('holy_window.timezone', 'Asia/Karachi');
        $startHms = (string) config('holy_window.start_time', '19:25:00');
        $endHms = (string) config('holy_window.end_time', '19:32:00');

        $now = Carbon::now($timezone);
        $start = $now->copy()->setTimeFromTimeString($startHms);
        $end = $now->copy()->setTimeFromTimeString($endHms);

        $inWindow = $now->gte($start) && $now->lt($end);
        $upcomingToday = $now->lt($start);
        $embed = $inWindow || $upcomingToday;

        $remainingSeconds = max(0, $end->getTimestamp() - $now->getTimestamp());
        $secondsUntilStart = max(0, $start->getTimestamp() - $now->getTimestamp());

        return [
            'embed' => $embed,
            'show_now' => $inWindow,
            'url' => $embed ? $url : null,
            'client_ip' => $clientIp,
            'ip_allowed' => true,
            'holy_screen' => true,
            'timezone' => $timezone,
            'server_unix' => $now->getTimestamp(),
            'start_unix' => $start->getTimestamp(),
            'ends_unix' => $end->getTimestamp(),
            'remaining_seconds' => $inWindow ? $remainingSeconds : 0,
            'seconds_until_start' => $upcomingToday ? $secondsUntilStart : 0,
            'server_now_pkt' => $now->format('Y-m-d H:i:s'),
            'window_start_pkt' => $start->format('Y-m-d H:i:s'),
            'window_end_pkt' => $end->format('Y-m-d H:i:s'),
        ];
    }

    protected static function resolveClientIp(Request $request): string
    {
        return trim((string) ($request->ip() ?: ($request->server('REMOTE_ADDR') ?: '')));
    }

    /**
     * @param  array<int,string>  $allowedIps
     */
    protected static function ipIsAllowed(string $clientIp, array $allowedIps): bool
    {
        if ($clientIp === '' || empty($allowedIps)) {
            return false;
        }

        foreach ($allowedIps as $allowed) {
            $allowed = trim((string) $allowed);
            if ($allowed !== '' && strcasecmp($clientIp, $allowed) === 0) {
                return true;
            }
        }

        return false;
    }
}
