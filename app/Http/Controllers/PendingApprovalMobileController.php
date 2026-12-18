<?php

namespace App\Http\Controllers;

use App\PendingApproval;
use App\Services\DeviceTrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Phone web view for /admin/pending-approvals.
 * Zoho login, then approve or reject with the same admin endpoints.
 */
class PendingApprovalMobileController extends Controller
{
    public function index(Request $request)
    {
        $request->session()->put('is_mobile_app', true);

        if (!Auth::check()) {
            return view('vendor.voyager.pending-approvals-mobile.browse', [
                'user' => null,
                'loginError' => session('approval_login_error'),
            ]);
        }

        $user = Auth::user();
        if (!$user->can('browse', new PendingApproval())) {
            abort(403, 'You do not have access to pending approvals.');
        }

        return view('vendor.voyager.pending-approvals-mobile.browse', [
            'user' => $user,
            'loginError' => null,
            'feedUrl' => url('/pending-approvals-mobile/feed'),
        ]);
    }

    public function zohoLogin(Request $request)
    {
        $request->session()->put('is_mobile_app', true);
        $request->session()->put('after_login_url', '/pending-approvals-mobile');
        $request->session()->save();

        return redirect()->to(url('auth/zoho'));
    }

    public function feed(Request $request)
    {
        return app(PendingApprovalController::class)->mobileFeed($request);
    }

    public function logout(Request $request)
    {
        $sessionId = $request->session()->getId();
        try {
            app(DeviceTrackingService::class)->recordLogout($sessionId);
        } catch (\Throwable $e) {
            // Logout must still return the user to the app.
        }
        if (function_exists('logoutSession')) {
            logoutSession($sessionId);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/pending-approvals-mobile');
    }

    public function manifest()
    {
        $icons = [];
        foreach ([192, 512] as $size) {
            $icons[] = [
                'src' => url('/pending-approvals-mobile/icon/' . $size) . '?v=2',
                'sizes' => $size . 'x' . $size,
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ];
        }

        return response()->json([
            'id' => url('/pending-approvals-mobile'),
            'name' => 'Print247 Approvals',
            'short_name' => 'Approvals',
            'description' => 'Approve Print247 pending requests',
            'start_url' => url('/pending-approvals-mobile'),
            'scope' => url('/'),
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#1f1f1f',
            'theme_color' => '#1f1f1f',
            'icons' => $icons,
        ])->header('Content-Type', 'application/manifest+json');
    }

    public function icon($size)
    {
        $size = (int) $size;
        $logoPath = public_path('images/print247_brand_logo.png');
        if (!in_array($size, [192, 512], true) || !function_exists('imagecreatetruecolor') || !is_file($logoPath)) {
            abort(404);
        }

        $logo = imagecreatefrompng($logoPath);
        $logoWidth = imagesx($logo);
        $logoHeight = imagesy($logo);

        $img = imagecreatetruecolor($size, $size);
        imagealphablending($img, true);
        imagesavealpha($img, true);
        $white = imagecolorallocate($img, 255, 255, 255);
        imagefilledrectangle($img, 0, 0, $size, $size, $white);

        // Keep the wordmark inside Android's maskable safe zone.
        $maxWidth = (int) ($size * 0.72);
        $maxHeight = (int) ($size * 0.36);
        $scale = min($maxWidth / $logoWidth, $maxHeight / $logoHeight);
        $drawWidth = max(1, (int) round($logoWidth * $scale));
        $drawHeight = max(1, (int) round($logoHeight * $scale));
        $dx = (int) (($size - $drawWidth) / 2);
        $dy = (int) (($size - $drawHeight) / 2);
        imagecopyresampled($img, $logo, $dx, $dy, 0, 0, $drawWidth, $drawHeight, $logoWidth, $logoHeight);
        imagedestroy($logo);

        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function serviceWorker()
    {
        $js = <<<'JS'
self.addEventListener('install', function (event) {
    self.skipWaiting();
});
self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});
self.addEventListener('fetch', function (event) {
    if (event.request.method !== 'GET') {
        return;
    }
    event.respondWith(fetch(event.request));
});
JS;

        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Service-Worker-Allowed' => '/',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
