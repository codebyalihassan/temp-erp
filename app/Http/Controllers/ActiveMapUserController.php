<?php

namespace App\Http\Controllers;

use App\ActivityLog;
use App\Models\Audit;
use App\Session as SessionModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\AuthenticatesUsers;

class ActiveMapUserController extends Controller
{
    use AuthenticatesUsers;

    public function index()
    {
        $ip = 3;
        $from_date = date('Y-m-d');
        $to_date = date('Y-m-d');
        $users = ActivityLog::where('longitude', '!=', null)
            ->whereDate('created_at', '>=', $from_date)
            ->whereDate('created_at', '<=', $to_date)
            ->orderByDesc('created_at')
            ->get();

        $users = $this->detail($users, $from_date, $to_date);
        $activeSessions = $this->getActiveSessions();

        return view('vendor.voyager.map.browse', compact('users', 'from_date', 'to_date', 'ip', 'activeSessions'));
    }

    public function store(Request $request)
    {
        $from_date = $request->from_date;
        $to_date = $request->end_date;
        $ip = $request->ip;

        $users = ActivityLog::where('longitude', '!=', null)
            ->whereDate('created_at', '>=', $from_date)
            ->whereDate('created_at', '<=', $to_date);

        if ($ip == 1) {
            $users = $users->whereIn('ip_address', ["103.207.87.203", "116.58.20.234", "103.207.87.243"])->get();
        } elseif ($ip == 2) {
            $users = $users->whereNotIn('ip_address', ["103.207.87.203", "116.58.20.234", "103.207.87.243"])->get();
        } else {
            $users = $users->get();
        }

        $users = $users->sortByDesc('created_at')->values();
        $users = $this->detail($users, $from_date, $to_date);
        $activeSessions = $this->getActiveSessions($ip);

        return view('vendor.voyager.map.browse', compact('users', 'from_date', 'to_date', 'ip', 'activeSessions'));
    }

    /**
     * Currently logged-in sessions (sessions.active = 1).
     */
    protected function getActiveSessions($ipFilter = 3)
    {
        $query = SessionModel::query()
            ->where('active', 1)
            ->whereNotNull('user_id')
            ->orderByDesc('last_activity');

        if ((int) $ipFilter === 1) {
            $query->whereIn('ip_address', ["103.207.87.203", "116.58.20.234", "103.207.87.243"]);
        } elseif ((int) $ipFilter === 2) {
            $query->whereNotIn('ip_address', ["103.207.87.203", "116.58.20.234", "103.207.87.243"]);
        }

        $sessions = $query->get();
        $userIds = $sessions->pluck('user_id')->unique()->filter()->values();
        $users = \App\Models\User::whereIn('id', $userIds)->get()->keyBy('id');

        foreach ($sessions as $session) {
            $user = $users->get($session->user_id);
            $session->username = $user ? $user->name : ('User #' . $session->user_id);
            $session->email = $user ? $user->email : null;
            $session->last_activity_at = $session->last_activity
                ? Carbon::createFromTimestamp($session->last_activity)->format('m-d-Y H:i:s')
                : null;
            $session->is_current = $session->id === session()->getId();
        }

        return $sessions;
    }

    public function detail($users, $from_date, $to_date)
    {
        // Keep every login session — do not collapse to one row per user.
        $activeByUserIp = SessionModel::query()
            ->where('active', 1)
            ->whereNotNull('user_id')
            ->get()
            ->groupBy(function ($row) {
                return $row->user_id . '|' . $row->ip_address;
            });

        foreach ($users as $user) {
            $user->total_query = Audit::wherein('auditable_type', ['App\Models\UsCustomerOrderLastest', 'App\Models\App\Models\UsCustomerOrderDetails'])->where('user_id', $user->user_id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
            $user->total_pdf = Audit::where('auditable_type', 'App\Pdf')->where('user_id', $user->user_id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
            $user->total_estimate = Audit::wherein('auditable_type', ['App\Models\UsEstimateInvoice', 'App\Models\UsEstimateInvoiceDetails'])->where('user_id', $user->user_id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
            $user->total_invoice = Audit::wherein('auditable_type', ['App\Models\Invoice'])->where('user_id', $user->user_id)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
            $key = $user->user_id . '|' . $user->ip_address;
            $user->is_online = $activeByUserIp->has($key);
            $user->session_status = $user->status ?: 'Login';
        }

        return $users;
    }

    public function savedActivityLogs(Request $request)
    {
        $cutoffTime = Carbon::now()->subHours(6);
        $userId = auth()->id();
        $clientIp = $request->ip();

        $rawLat = $request->input('latitude');
        $rawLng = $request->input('longitude');
        $hasGps = $rawLat !== null && $rawLat !== '' && $rawLng !== null && $rawLng !== '';

        if ($hasGps) {
            $accuracy = $request->input('location_accuracy');

            // Prefer <=10m when available; still save location so map updates without waiting.
            $lat = (string) $rawLat;
            $lng = (string) $rawLng;

            // Mark session verified first so ERP stays logged in even if activity DB write fails.
            session([
                'location_verified' => true,
                'login_latitude' => $lat,
                'login_longitude' => $lng,
                'login_location_accuracy' => $accuracy,
            ]);
            session()->forget('location_grace_until');

            try {
                // Match by user + IP so each login session keeps its own location row.
                $activityExists = ActivityLog::where('user_id', $userId)
                    ->where('ip_address', $clientIp)
                    ->whereDate('created_at', Carbon::today())
                    ->where('created_at', '>=', $cutoffTime)
                    ->first();

                if (!$activityExists) {
                    $activity = new ActivityLog();
                    $activity->user_id = $userId;
                    $activity->username = auth()->user()->name;
                    $activity->ip_address = $clientIp;
                    $activity->longitude = $lng;
                    $activity->latitude = $lat;
                    $activity->status = 'Login';
                    $activity->save();
                } else {
                    $activityExists->longitude = $lng;
                    $activityExists->latitude = $lat;
                    $activityExists->save();
                }
            } catch (\Throwable $e) {
                // ignore activity log failures
            }

            if (function_exists('syncUserLoginSession')) {
                try {
                    syncUserLoginSession(
                        $userId,
                        $request->session()->getId(),
                        $clientIp,
                        $request->userAgent(),
                        $lat,
                        $lng
                    );
                } catch (\Throwable $e) {
                    // ignore
                }
            }

            return response()->json(['status' => 1]);
        }

        // Admin + users.login_without_location=1: location optional.
        if (isExemptFromLocationRules(auth()->user())) {
            return response()->json(['status' => 1]);
        }

        // Already have real GPS in session — ignore false "missing location" posts
        // (browser timeouts / position-unavailable are not permission denial).
        $sessionLat = session('login_latitude');
        $sessionLng = session('login_longitude');
        $alreadyVerified = session('location_verified')
            && $sessionLat !== null && $sessionLat !== ''
            && $sessionLng !== null && $sessionLng !== '';
        if ($alreadyVerified) {
            return response()->json(['status' => 1, 'skipped' => true]);
        }

        // Browser reported no location access → logout immediately.
        // (force_logout=1 from master.js; also logout if never verified.)
        $forceLogout = (int) $request->input('force_logout', 0) === 1;
        if (!$forceLogout) {
            return response()->json(['status' => 1, 'skipped' => true]);
        }

        try {
            ActivityLog::create([
                'ip_address' => $clientIp,
                'user_id' => $userId,
                'username' => optional(auth()->user())->name,
                'status' => 'Location Disable Logout',
            ]);
        } catch (\Throwable $e) {
            // ignore
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'status' => 2,
            'message' => 'Location access is required. Please enable location and log in again.',
        ]);
    }
}
