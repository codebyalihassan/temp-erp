<?php

namespace App\Http\Controllers\Auth;

use App\ActivityLog;
use App\Http\Controllers\Controller;
use App\Models\ErpLoginSession;
use App\Models\User;
use App\Services\DeviceTrackingService;
use App\Session as SessionModel;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Foundation\Auth\ThrottlesLogins;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\RedirectsUsers;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;

class CustomAuthController extends Controller
{
    use AuthenticatesUsers;

    public function postLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        // Password login is restricted; use Zoho unless users.allow_password_login = 1.
        if (!$this->canLoginWithPassword($request->input('email'))) {
            throw ValidationException::withMessages([
                $this->username() => ['Password login is disabled. Please sign in with Zoho.'],
            ]);
        }

        if ($this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);

            return $this->sendLockoutResponse($request);
        }

        $credentials = $this->credentials($request);
        if ($this->guard()->attempt($credentials, $request->has('remember'))) {
            $this->createActivity($request);

            $this->createSession($request);

            try {
                app(DeviceTrackingService::class)->recordLogin(
                    auth()->user(),
                    $request,
                    ErpLoginSession::METHOD_PASSWORD
                );
            } catch (\Throwable $e) {
                // Device tracking must never block successful login.
            }

            // Fetch and store motivational quote for the user's department

            $path = $this->redirectPath();
            if (checkUserRoles('it_department')) {
                $path = "admin/us-customer-order-latests";
            }
            userLoggedIn();
            //            dd($path);
            return $request->wantsJson()
                ? new JsonResponse([], 204)
                : redirect()->intended(url($path));
        }

        $this->incrementLoginAttempts($request);

        return $this->sendFailedLoginResponse($request);
    }

    /**
     * Password login allowed only when users.allow_password_login = 1.
     */
    private function canLoginWithPassword(?string $email): bool
    {
        $email = strtolower(trim((string) $email));
        if ($email === '') {
            return false;
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        return $user ? $user->canLoginWithPassword() : false;
    }

    function createActivity($request)
    {
        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');

        $activity = ActivityLog::create([
            'ip_address' => $request->ip(),
            'user_id'    => auth()->id(),
            'username'   => auth()->user()->name ?? null,
            'longitude'  => $longitude,
            'latitude'   => $latitude,
            'status'     => 'Login',
        ]);

        $accuracy = $request->input('location_accuracy');
        $hasGps = $latitude !== null && $latitude !== '' && $longitude !== null && $longitude !== '';

        // Store browser GPS when present. Otherwise start a short grace window so the
        // browser can report location after redirect; middleware enforces thereafter.
        if ($hasGps) {
            $request->session()->put('location_verified', true);
            $request->session()->forget('location_grace_until');
            $request->session()->put('login_latitude', $latitude);
            $request->session()->put('login_longitude', $longitude);
            $request->session()->put('login_location_accuracy', $accuracy);

            if (function_exists('syncUserLoginSession')) {
                syncUserLoginSession(
                    auth()->id(),
                    $request->session()->getId(),
                    $request->ip(),
                    $request->userAgent(),
                    $latitude,
                    $longitude
                );
            }
        } else {
            $request->session()->forget('location_verified');
            $grace = class_exists(\App\Http\Middleware\EnsureLocationAccess::class)
                ? \App\Http\Middleware\EnsureLocationAccess::GRACE_SECONDS
                : 20;
            $request->session()->put('location_grace_until', time() + $grace);
            $request->session()->put('location_grace_used', 1);
        }
    }

    protected function createSession($request)
    {
        try {
            $id = $request->session()->getId();
            $user = auth()->user();

            if (function_exists('syncUserLoginSession')) {
                // Re-pass login GPS so a regenerated session id still gets lat/long.
                syncUserLoginSession(
                    $user->id,
                    $id,
                    $request->ip(),
                    $request->userAgent(),
                    $request->session()->get('login_latitude'),
                    $request->session()->get('login_longitude')
                );
            } else {
                SessionModel::updateOrCreate(
                    ['id' => $id],
                    [
                        'user_id'       => $user->id,
                        'user_agent'    => $request->userAgent(),
                        'ip_address'    => $request->ip(),
                        'last_activity' => now()->timestamp,
                        'active'        => 1,
                    ]
                );
            }
            $request->session()->put('login_ip', $request->ip());
            if (!$user->last_seen || now()->diffInMinutes($user->last_seen) >= 5) {
                $user->update(['last_seen' => now()]);
            }
        } catch (\Exception $e) {
        }
    }
    protected function guard()
    {
        return Auth::guard(app('VoyagerGuard'));
    }

    public function redirectTo()
    {
        return config('voyager.user.redirect', route('voyager.dashboard'));
    }

    public function logout(Request $request)
    {
        //        dd("hello");
        $sessionId = $request->session()->getId();
        $user_id = Session::get('usermain');
        Session::forget('usermain');
        if ($user_id) {
            $user = User::find($user_id);
            Auth::guard()->login($user);
            return redirect()->route('voyager.dashboard');
        }
        try {
            app(DeviceTrackingService::class)->recordLogout($sessionId);
        } catch (\Throwable $e) {
            // Device tracking must never block logout.
        }

        logoutSession($sessionId);
        Cache::forget("new_auth_user");
        Auth::logout();

        return redirect()->route('voyager.login');
    }

    public function logoutFromOtherDevices()
    {
        Session::where("user_id", auth()->user()->id)->where("id", "!=", session()->getId())->update(["active" => 1]);
        return redirect()->back();
    }


    public function getMotivationalQuote(Request $request, $quoteType)
    {

        $user = Auth::user();
        if ($quoteType == 'morning') {
            if($user->morning_quote == 1){
                return response()->json([
                    'success' => false,
                    'html' => ''
                ]);
            }
            DB::table('users')->where('id', $user->id)->update(['morning_quote' => 1]);
        } else {        
            if($user->afternoon_quote == 1){
                return response()->json([
                    'success' => false,
                    'html' => ''
                ]);
            }    
            DB::table('users')->where('id', $user->id)->update(['afternoon_quote' => 1,'morning_quote' => 1]);
        }
        $quote = getMotivationalQuoteForUser($quoteType);
        $isCalculatePricePage = (bool)$request->isCalculatePricePage;
        $userName = Auth::user()->name ?? 'User';
        $html = view("vendor.voyager.quote-modal", compact('quote', 'userName', 'quoteType', 'isCalculatePricePage'))->render();
        return response()->json([
            'success' => true,
            'html' => $html
        ]);
    }
}
