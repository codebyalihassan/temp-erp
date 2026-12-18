<?php

namespace App\Http\Controllers;

use App\ActivityLog;
use App\Models\ErpLoginSession;
use App\Models\User;
use App\Session as SessionModel;
use App\Services\DeviceTrackingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ActiveLoginSessionController extends Controller
{
    /** Max idle minutes before a session is considered expired. */
    public const MAX_IDLE_MINUTES = 120;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->ensureAdmin();

            return $next($request);
        });
    }

    /**
     * Only admin role can open / manage active login sessions.
     */
    protected function ensureAdmin(): void
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'hasRole') || !$user->hasRole('admin')) {
            abort(403, 'Only admin can access active login sessions.');
        }
    }

    public function index(Request $request)
    {
        // Expire idle sessions first so browse only shows valid ones.
        if (function_exists('inActiveExpiredSessions')) {
            inActiveExpiredSessions();
        }

        // Ensure the current browser session is recorded and same-browser duplicates closed.
        if (auth()->check() && function_exists('syncUserLoginSession')) {
            try {
                syncUserLoginSession(
                    auth()->id(),
                    $request->session()->getId(),
                    $request->ip(),
                    $request->userAgent()
                );
            } catch (\Throwable $e) {
                // Browse page must still load even if tracking fails.
            }
        }

        $maxIdleMinutes = (int) config('session.lifetime', self::MAX_IDLE_MINUTES);
        if ($maxIdleMinutes <= 0) {
            $maxIdleMinutes = self::MAX_IDLE_MINUTES;
        }
        $minLastActivity = time() - ($maxIdleMinutes * 60);
        $todayStartTs = Carbon::today()->startOfDay()->timestamp;

        // Active now + today's inactive (logged out / expired) sessions.
        $sessions = SessionModel::query()
            ->whereNotNull('user_id')
            ->where(function ($q) use ($minLastActivity, $todayStartTs) {
                $q->where(function ($active) use ($minLastActivity) {
                    $active->where('active', 1)
                        ->where('last_activity', '>=', $minLastActivity);
                })->orWhere(function ($inactiveToday) use ($todayStartTs) {
                    $inactiveToday->where('active', 0)
                        ->where('last_activity', '>=', $todayStartTs);
                });
            })
            ->orderByDesc('last_activity')
            ->get();

        $users = User::whereIn('id', $sessions->pluck('user_id')->unique()->filter()->values())
            ->get()
            ->keyBy('id');

        $locationDays = 10;
        $locationsByUser = $this->buildLocationsByUser(
            $sessions->pluck('user_id')->unique()->filter()->map(fn($id) => (int) $id)->values()->all(),
            $locationDays
        );

        $rows = $sessions
            ->groupBy('user_id')
            ->map(function ($userSessions, $userId) use ($users, $maxIdleMinutes, $locationsByUser, $minLastActivity) {
                $user = $users->get($userId);
                $latest = $userSessions->sortByDesc('last_activity')->first();
                $uid = (int) $userId;
                $locations = $locationsByUser[$uid] ?? [];

                $activeUserSessions = $userSessions->filter(function ($session) use ($minLastActivity) {
                    return (int) $session->active === 1 && (int) $session->last_activity >= $minLastActivity;
                });
                $inactiveUserSessions = $userSessions->filter(function ($session) {
                    return (int) $session->active !== 1;
                });

                $detailSessions = $userSessions->map(function ($session) use ($maxIdleMinutes, $minLastActivity) {
                    $lastActivity = $session->last_activity
                        ? Carbon::createFromTimestamp($session->last_activity)
                        : null;
                    $expiresAt = $lastActivity
                        ? $lastActivity->copy()->addMinutes($maxIdleMinutes)
                        : null;
                    $idleMinutes = $lastActivity
                        ? $lastActivity->diffInMinutes(now())
                        : null;
                    $isActive = (int) $session->active === 1
                        && (int) $session->last_activity >= $minLastActivity;

                    $coords = $this->resolveSessionGps($session);

                    return (object) [
                        'id' => $session->id,
                        'ip_address' => $session->ip_address,
                        'user_agent' => $session->user_agent,
                        'last_activity_at' => $lastActivity
                            ? $lastActivity->format('Y-m-d H:i:s')
                            : null,
                        'expires_at' => $expiresAt
                            ? $expiresAt->format('Y-m-d H:i:s')
                            : null,
                        'idle_minutes' => $idleMinutes,
                        'is_current' => $session->id === session()->getId(),
                        'is_active' => $isActive,
                        'latitude' => $coords['lat'],
                        'longitude' => $coords['lng'],
                    ];
                })->values();

                return (object) [
                    'user_id' => $uid,
                    'name' => $user ? $user->name : ('User #' . $uid),
                    'email' => $user ? $user->email : null,
                    'active_sessions' => $activeUserSessions->count(),
                    'inactive_sessions' => $inactiveUserSessions->count(),
                    'total_sessions' => $userSessions->count(),
                    'ips' => $userSessions->pluck('ip_address')->filter()->unique()->values()->all(),
                    'last_activity_at' => $latest && $latest->last_activity
                        ? Carbon::createFromTimestamp($latest->last_activity)->format('Y-m-d H:i:s')
                        : null,
                    'sessions' => $detailSessions,
                    'locations' => $locations,
                    'locations_count' => count($locations),
                    'is_online' => $activeUserSessions->count() > 0,
                ];
            })
            ->sortByDesc(function ($row) {
                return sprintf('%d-%s', $row->is_online ? 1 : 0, $row->last_activity_at ?? '');
            })
            ->values();

        $totalUsers = $rows->count();
        $totalSessions = $sessions->filter(fn($s) => (int) $s->active === 1 && (int) $s->last_activity >= $minLastActivity)->count();
        $totalInactiveToday = $sessions->filter(fn($s) => (int) $s->active !== 1)->count();
        $onlineUsers = $rows->where('is_online', true)->count();

        $passwordUsers = collect();
        $passwordAllowedCount = 0;
        $locationUsers = collect();
        $locationOptionalCount = 0;
        $holyUsers = collect();
        $holyAllowedCount = 0;

        $passwordUsers = User::query()
            ->orderByDesc('allow_password_login')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'allow_password_login', 'is_active']);
        $passwordAllowedCount = $passwordUsers->where('allow_password_login', 1)->count();

        if (Schema::hasColumn('users', 'login_without_location')) {
            $locationUsers = User::query()
                ->orderByDesc('login_without_location')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'login_without_location', 'is_active']);
            $locationOptionalCount = $locationUsers->where('login_without_location', 1)->count();
        }

        if (Schema::hasColumn('users', 'holy_screen')) {
            $holyUsers = User::query()
                ->orderByDesc('holy_screen')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'holy_screen', 'is_active']);
            $holyAllowedCount = $holyUsers->where('holy_screen', 1)->count();
        }

        $historyRows = collect();
        $historyDays = 10;
        if (Schema::hasTable('erp_login_sessions')) {
            $historyRows = ErpLoginSession::query()
                ->with(['user:id,name,email', 'device:id,device_name,browser_name,os_name,platform'])
                ->where('login_at', '>=', now()->subDays($historyDays)->startOfDay())
                ->orderByDesc('login_at')
                ->limit(500)
                ->get()
                ->map(function (ErpLoginSession $item) {
                    $deviceLabel = null;
                    if ($item->device) {
                        $parts = array_filter([
                            $item->device->device_name,
                            $item->device->browser_name,
                            $item->device->os_name,
                            $item->device->platform,
                        ]);
                        $deviceLabel = $parts ? implode(' / ', $parts) : null;
                    }

                    return (object) [
                        'id' => $item->id,
                        'user_id' => $item->user_id,
                        'name' => $item->user ? $item->user->name : ('User #' . $item->user_id),
                        'email' => $item->user ? $item->user->email : null,
                        'login_method' => $item->login_method,
                        'ip_address' => $item->ip_address,
                        'device' => $deviceLabel,
                        'user_agent' => $item->user_agent,
                        'login_at' => $item->login_at
                            ? $item->login_at->format('Y-m-d H:i:s')
                            : null,
                        'logout_at' => $item->logout_at
                            ? $item->logout_at->format('Y-m-d H:i:s')
                            : null,
                        'last_activity_at' => $item->last_activity_at
                            ? $item->last_activity_at->format('Y-m-d H:i:s')
                            : null,
                        'status' => $item->status,
                    ];
                });
        }

        $activeTab = $request->get('tab', 'sessions');
        $selectedMapUserId = (int) $request->get('user_id', 0);

        // Map markers: active + today's inactive sessions with lat/long.
        $mapUsers = $this->buildMapUsers($sessions, $users);

        $mapPickerUsers = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('vendor.voyager.active-login-sessions.browse', compact(
            'rows',
            'totalUsers',
            'totalSessions',
            'totalInactiveToday',
            'onlineUsers',
            'maxIdleMinutes',
            'passwordUsers',
            'passwordAllowedCount',
            'locationUsers',
            'locationOptionalCount',
            'holyUsers',
            'holyAllowedCount',
            'activeTab',
            'mapUsers',
            'historyRows',
            'historyDays',
            'mapPickerUsers',
            'selectedMapUserId'
        ));
    }

    /**
     * JSON: all known login places for one user (for User Map tab).
     */
    public function userLocations(Request $request)
    {
        $userId = (int) $request->input('user_id', 0);
        $user = User::find($userId);
        if (! $user) {
            return response()->json([
                'ok' => false,
                'message' => 'User not found.',
                'locations' => [],
            ], 404);
        }

        $byUser = $this->buildLocationsByUser([$userId], null);
        $locations = $byUser[$userId] ?? [];

        return response()->json([
            'ok' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'count' => count($locations),
            'locations' => $locations,
        ]);
    }

    /**
     * Distinct login places per user — browser GPS only (sessions.latitude / longitude).
     * Pass null $days for full history (User Map tab).
     *
     * @param  int[]  $userIds
     * @return array<int, list<array{lat: float, lng: float, ip: ?string, at: ?string, source: string}>>
     */
    protected function buildLocationsByUser(array $userIds, ?int $days = 10): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if ($userIds === [] || ! Schema::hasColumn('sessions', 'latitude')) {
            return [];
        }

        $from = $days === null ? null : now()->subDays($days)->startOfDay();
        $byUser = [];

        $sessionQuery = SessionModel::query()
            ->whereIn('user_id', $userIds)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', '')
            ->where('longitude', '!=', '')
            ->where('latitude', '!=', 0)
            ->where('longitude', '!=', 0);
        if ($from) {
            $sessionQuery->where('last_activity', '>=', $from->timestamp);
        }
        $sessionRows = $sessionQuery
            ->orderByDesc('last_activity')
            ->limit($days === null ? 2000 : 500)
            ->get(['user_id', 'ip_address', 'latitude', 'longitude', 'last_activity']);

        foreach ($sessionRows as $session) {
            $lat = (float) $session->latitude;
            $lng = (float) $session->longitude;
            if ($lat == 0.0 && $lng == 0.0) {
                continue;
            }
            // Skip coarse IP/state-center style coords; keep real GPS decimals.
            if (! $this->looksLikeGpsCoordinate($session->latitude, $session->longitude)) {
                continue;
            }

            $uid = (int) $session->user_id;
            $ip = $session->ip_address;
            $key = round($lat, 5) . '|' . round($lng, 5) . '|' . ($ip ?? '');
            if (isset($byUser[$uid][$key])) {
                continue;
            }

            $byUser[$uid][$key] = [
                'lat' => $lat,
                'lng' => $lng,
                'ip' => $ip,
                'at' => $session->last_activity
                    ? Carbon::createFromTimestamp($session->last_activity)->format('Y-m-d H:i:s')
                    : null,
                'source' => 'gps',
            ];
        }

        $out = [];
        foreach ($byUser as $uid => $locs) {
            $list = array_values($locs);
            usort($list, function ($a, $b) {
                return strcmp((string) ($b['at'] ?? ''), (string) ($a['at'] ?? ''));
            });
            $out[(int) $uid] = $list;
        }

        return $out;
    }

    /**
     * Resolve GPS for a session row: own coords, then same user+IP sibling, then activity_log.
     * Also backfills sessions.latitude/longitude when recovered.
     *
     * @return array{lat: ?float, lng: ?float}
     */
    protected function resolveSessionGps($session): array
    {
        if ($this->looksLikeGpsCoordinate($session->latitude ?? null, $session->longitude ?? null)) {
            return [
                'lat' => (float) $session->latitude,
                'lng' => (float) $session->longitude,
            ];
        }

        $uid = (int) ($session->user_id ?? 0);
        $ip = $session->ip_address ?? null;
        if ($uid < 1) {
            return ['lat' => null, 'lng' => null];
        }

        $sibling = SessionModel::query()
            ->where('user_id', $uid)
            ->where('id', '!=', $session->id)
            ->when($ip, fn($q) => $q->where('ip_address', $ip))
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', '')
            ->where('longitude', '!=', '')
            ->orderByDesc('last_activity')
            ->first();

        if ($sibling && $this->looksLikeGpsCoordinate($sibling->latitude, $sibling->longitude)) {
            $this->backfillSessionGps($session->id, $sibling->latitude, $sibling->longitude);

            return [
                'lat' => (float) $sibling->latitude,
                'lng' => (float) $sibling->longitude,
            ];
        }

        $log = ActivityLog::query()
            ->where('user_id', $uid)
            ->when($ip, fn($q) => $q->where('ip_address', $ip))
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', '')
            ->where('longitude', '!=', '')
            ->whereDate('created_at', '>=', now()->subDays(1)->toDateString())
            ->orderByDesc('id')
            ->first();

        if ($log && $this->looksLikeGpsCoordinate($log->latitude, $log->longitude)) {
            $this->backfillSessionGps($session->id, $log->latitude, $log->longitude);

            return [
                'lat' => (float) $log->latitude,
                'lng' => (float) $log->longitude,
            ];
        }

        return ['lat' => null, 'lng' => null];
    }

    protected function backfillSessionGps(string $sessionId, $latitude, $longitude): void
    {
        try {
            SessionModel::query()
                ->where('id', $sessionId)
                ->where(function ($q) {
                    $q->whereNull('latitude')
                        ->orWhere('latitude', '')
                        ->orWhereNull('longitude')
                        ->orWhere('longitude', '');
                })
                ->update([
                    'latitude' => (string) $latitude,
                    'longitude' => (string) $longitude,
                ]);
        } catch (\Throwable $e) {
            // Browse page must still load.
        }
    }

    /**
     * Real browser GPS usually has several decimal places (login stores 8).
     * Reject empty / zero / very coarse placeholders.
     */
    protected function looksLikeGpsCoordinate($latitude, $longitude): bool
    {
        $latStr = trim((string) $latitude);
        $lngStr = trim((string) $longitude);
        if ($latStr === '' || $lngStr === '') {
            return false;
        }

        if (! is_numeric($latStr) || ! is_numeric($lngStr)) {
            return false;
        }

        $lat = (float) $latStr;
        $lng = (float) $lngStr;
        if ($lat == 0.0 && $lng == 0.0) {
            return false;
        }
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return false;
        }

        // Require fractional precision typical of GPS (not whole-number state centers).
        $latDecimals = strlen(substr(strrchr($latStr, '.'), 1) ?: '');
        $lngDecimals = strlen(substr(strrchr($lngStr, '.'), 1) ?: '');

        return $latDecimals >= 4 && $lngDecimals >= 4;
    }

    /**
     * Build map pins from browser GPS on sessions only (no activity_logs).
     */
    protected function buildMapUsers($sessions, $users)
    {
        $mapUsers = collect();
        $hasLatCol = Schema::hasColumn('sessions', 'latitude');
        if (! $hasLatCol) {
            return $mapUsers;
        }

        foreach ($sessions as $session) {
            if (! $this->looksLikeGpsCoordinate($session->latitude ?? null, $session->longitude ?? null)) {
                continue;
            }

            $lat = (float) $session->latitude;
            $lng = (float) $session->longitude;
            $uid = (int) $session->user_id;
            $user = $users->get($uid);
            $mapUsers->push((object) [
                'user_id' => $uid,
                'name' => $user ? $user->name : ('User #' . $uid),
                'email' => $user ? $user->email : null,
                'ip_address' => $session->ip_address,
                'latitude' => $lat,
                'longitude' => $lng,
                'last_activity_at' => $session->last_activity
                    ? Carbon::createFromTimestamp($session->last_activity)->format('Y-m-d H:i:s')
                    : null,
            ]);
        }

        return $mapUsers->values();
    }

    /**
     * Toggle users.allow_password_login (admin only).
     */
    public function togglePasswordAccess(Request $request)
    {
        if (!Schema::hasColumn('users', 'allow_password_login')) {
            return redirect()
                ->route('admin.active-login-sessions', ['tab' => 'password'])
                ->with(['message' => 'Column allow_password_login not found. Run the SQL first.', 'alert-type' => 'error']);
        }

        $userId = (int) $request->input('user_id', 0);
        $user = User::find($userId);
        if (!$user) {
            return redirect()
                ->route('admin.active-login-sessions', ['tab' => 'password'])
                ->with(['message' => 'User not found.', 'alert-type' => 'error']);
        }

        $user->allow_password_login = $user->allow_password_login ? 0 : 1;
        $user->save();

        $status = $user->allow_password_login ? 'enabled' : 'disabled';

        return redirect()
            ->route('admin.active-login-sessions', ['tab' => 'password'])
            ->with([
                'message' => "Password login {$status} for {$user->email}.",
                'alert-type' => 'success',
            ]);
    }

    /**
     * Toggle users.login_without_location (admin only).
     */
    public function toggleLocationOptional(Request $request)
    {
        if (!Schema::hasColumn('users', 'login_without_location')) {
            return redirect()
                ->route('admin.active-login-sessions', ['tab' => 'location'])
                ->with(['message' => 'Column login_without_location not found. Run the migration first.', 'alert-type' => 'error']);
        }

        $userId = (int) $request->input('user_id', 0);
        $user = User::find($userId);
        if (!$user) {
            return redirect()
                ->route('admin.active-login-sessions', ['tab' => 'location'])
                ->with(['message' => 'User not found.', 'alert-type' => 'error']);
        }

        $user->login_without_location = $user->login_without_location ? 0 : 1;
        $user->save();

        $status = $user->login_without_location ? 'enabled' : 'disabled';

        return redirect()
            ->route('admin.active-login-sessions', ['tab' => 'location'])
            ->with([
                'message' => "Login without location {$status} for {$user->email}.",
                'alert-type' => 'success',
            ]);
    }

    /**
     * Toggle users.holy_screen (admin only).
     */
    public function toggleHolyScreen(Request $request)
    {
        if (!Schema::hasColumn('users', 'holy_screen')) {
            return redirect()
                ->route('admin.active-login-sessions', ['tab' => 'holy'])
                ->with(['message' => 'Column holy_screen not found. Run the migration/SQL first.', 'alert-type' => 'error']);
        }

        $userId = (int) $request->input('user_id', 0);
        $user = User::find($userId);
        if (!$user) {
            return redirect()
                ->route('admin.active-login-sessions', ['tab' => 'holy'])
                ->with(['message' => 'User not found.', 'alert-type' => 'error']);
        }

        $user->holy_screen = $user->holy_screen ? 0 : 1;
        $user->save();

        $status = $user->holy_screen ? 'enabled' : 'disabled';

        return redirect()
            ->route('admin.active-login-sessions', ['tab' => 'holy'])
            ->with([
                'message' => "Holy screen {$status} for {$user->email}.",
                'alert-type' => 'success',
            ]);
    }

    /**
     * Expire a tracked login session so that user must log in again.
     */
    public function expire(Request $request)
    {
        $sessionId = trim((string) $request->input('session_id', ''));
        if ($sessionId === '') {
            return redirect()
                ->route('admin.active-login-sessions')
                ->with(['message' => 'Invalid session.', 'alert-type' => 'error']);
        }

        $session = SessionModel::find($sessionId);
        if (!$session || (int) $session->active !== 1) {
            return redirect()
                ->route('admin.active-login-sessions')
                ->with(['message' => 'Session not found or already expired.', 'alert-type' => 'warning']);
        }

        $wasCurrent = $this->revokeSession($session);

        if ($wasCurrent) {
            return $this->logoutCurrentAndRedirect($request);
        }

        return redirect()
            ->route('admin.active-login-sessions')
            ->with(['message' => 'Session expired. That user must log in again.', 'alert-type' => 'success']);
    }

    /**
     * Expire ALL active sessions for one user (one click).
     */
    public function expireUser(Request $request)
    {
        $userId = (int) $request->input('user_id', 0);
        if ($userId <= 0) {
            return redirect()
                ->route('admin.active-login-sessions')
                ->with(['message' => 'Invalid user.', 'alert-type' => 'error']);
        }

        $sessions = SessionModel::query()
            ->where('user_id', $userId)
            ->where('active', 1)
            ->get();

        if ($sessions->isEmpty()) {
            return redirect()
                ->route('admin.active-login-sessions')
                ->with(['message' => 'No active sessions for this user.', 'alert-type' => 'warning']);
        }

        $hitCurrent = false;
        foreach ($sessions as $session) {
            if ($this->revokeSession($session)) {
                $hitCurrent = true;
            }
        }

        if ($hitCurrent) {
            return $this->logoutCurrentAndRedirect($request);
        }

        return redirect()
            ->route('admin.active-login-sessions')
            ->with([
                'message' => 'All sessions expired for that user. They must log in again.',
                'alert-type' => 'success',
            ]);
    }

    /**
     * Expire ALL active sessions for everyone (keeps your current browser session).
     */
    public function expireAll(Request $request)
    {
        $currentId = $request->session()->getId();

        $sessions = SessionModel::query()
            ->where('active', 1)
            ->whereNotNull('user_id')
            ->get();

        $count = 0;
        foreach ($sessions as $session) {
            if ($session->id === $currentId) {
                continue; // keep admin's own current session
            }
            $this->revokeSession($session);
            $count++;
        }

        // Keep current browser logged in even if other devices of same user were revoked.
        if (auth()->check()) {
            Cache::forget('erp_force_relogin_user:' . auth()->id());
            Cache::forget('erp_revoked_session:' . $currentId);
            session(['erp_login_at' => time()]);
            SessionModel::where('id', $currentId)->update(['active' => 1, 'last_activity' => time()]);
        }

        return redirect()
            ->route('admin.active-login-sessions')
            ->with([
                'message' => "Expired {$count} session(s). All other users must log in again.",
                'alert-type' => 'success',
            ]);
    }

    /**
     * Mark one DB session revoked + delete file session. Returns true if it was current browser.
     */
    protected function revokeSession(SessionModel $session): bool
    {
        $sessionId = (string) $session->id;
        $userId = (int) $session->user_id;
        $wasCurrent = $sessionId === session()->getId();

        $session->active = 0;
        $session->save();

        Cache::put('erp_revoked_session:' . $sessionId, 1, now()->addDays(2));
        if ($userId > 0) {
            Cache::put('erp_force_relogin_user:' . $userId, time(), now()->addDays(2));

            $user = User::find($userId);
            if ($user) {
                $user->setRememberToken(Str::random(60));
                $user->save();
            }
        }

        try {
            app(DeviceTrackingService::class)->recordLogout($sessionId);
        } catch (\Throwable $e) {
            // ignore
        }

        if (function_exists('logoutSession')) {
            logoutSession($sessionId);
        }

        $this->destroyDriverSession($sessionId);

        return $wasCurrent;
    }

    protected function logoutCurrentAndRedirect(Request $request)
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Cookie::queue(Cookie::forget(auth()->getRecallerName()));

        return redirect('/admin/login')
            ->withErrors(['email' => 'Your session was expired. Please log in again.']);
    }

    /**
     * Remove Laravel file session storage for the given id.
     */
    protected function destroyDriverSession(string $sessionId): void
    {
        if (config('session.driver') !== 'file') {
            return;
        }

        $dir = storage_path('framework/sessions');
        $candidates = [
            $dir . DIRECTORY_SEPARATOR . $sessionId,
            $dir . DIRECTORY_SEPARATOR . 'sess_' . $sessionId,
        ];

        foreach ($candidates as $path) {
            if (File::exists($path)) {
                File::delete($path);
            }
        }
    }
}
