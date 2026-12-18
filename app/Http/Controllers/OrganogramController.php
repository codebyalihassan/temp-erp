<?php

// namespace App\Http\Controllers;

// use Illuminate\Support\Facades\Http;
// use Illuminate\Support\Facades\Log;

// class OrganogramController extends Controller
// {
//     public function index()
//     {
//         return response()
//             ->view('organogram.index', [
//                 'dataUrl' => route('organogram.data'),
//                 'companyLogo' => config('organogram.base_url') . '/images/ceo-shoaib-elahi.png',
//             ])
//             ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
//             ->header('Pragma', 'no-cache');
//     }

//     /**
//      * Server-side proxy: fetch live organogram JSON from Biotech ERP.
//      */
//     public function data()
//     {
//         try {
//             $url = config('organogram.base_url') . config('organogram.data_path');
//             $response = Http::timeout(config('organogram.timeout'))
//                 ->acceptJson()
//                 ->get($url);

//             if (!$response->successful()) {
//                 Log::warning('Organogram proxy data failed', [
//                     'status' => $response->status(),
//                     'url' => $url,
//                 ]);

//                 return response()->json([
//                     'success' => false,
//                     'message' => 'Unable to load organogram from Biotech ERP.',
//                 ], 502);
//             }

//             $body = $response->json();
//             if (!is_array($body)) {
//                 return response()->json([
//                     'success' => false,
//                     'message' => 'Invalid organogram response from Biotech ERP.',
//                 ], 502);
//             }

//             if (isset($body['data'])) {
//                 $body['data'] = $this->rewritePhotoUrls($body['data']);
//             }

//             return response()->json($body);
//         } catch (\Throwable $e) {
//             Log::error('OrganogramController@data: ' . $e->getMessage());

//             return response()->json([
//                 'success' => false,
//                 'message' => config('app.debug') ? $e->getMessage() : 'Unable to load organogram.',
//             ], 500);
//         }
//     }

//     /**
//      * Server-side proxy for employee photos from Biotech ERP.
//      * Prefer /organogram/photo (returns image/jpeg); employee-tree path often returns HTML.
//      */
//     public function photo($id)
//     {
//         try {
//             $id = (int) $id;
//             $base = rtrim((string) config('organogram.base_url'), '/');
//             $timeout = (int) config('organogram.timeout', 30);

//             $candidates = array_values(array_unique(array_filter([
//                 $base . rtrim((string) config('organogram.photo_path'), '/') . '/' . $id,
//                 $base . '/organogram/photo/' . $id,
//                 $base . '/app/employee-tree/photo/' . $id,
//             ])));

//             foreach ($candidates as $url) {
//                 $response = Http::timeout($timeout)
//                     ->withHeaders(['Accept' => 'image/*,*/*'])
//                     ->get($url);

//                 if (!$response->successful()) {
//                     continue;
//                 }

//                 $contentType = strtolower((string) ($response->header('Content-Type') ?: ''));
//                 if ($contentType !== '' && strpos($contentType, 'image/') !== 0) {
//                     continue;
//                 }

//                 return response($response->body(), 200, [
//                     'Content-Type' => $contentType !== '' ? $contentType : 'image/jpeg',
//                     'Cache-Control' => 'public, max-age=86400',
//                 ]);
//             }

//             abort(404);
//         } catch (\Throwable $e) {
//             Log::error('OrganogramController@photo: ' . $e->getMessage());
//             abort(404);
//         }
//     }

//     /**
//      * Point avatar URLs at our local photo proxy (same-origin for the Blade UI).
//      *
//      * Walks the array instead of string-replacing JSON — json_encode escapes
//      * slashes as \/ which broke the previous str_replace approach.
//      *
//      * @param  mixed  $payload
//      * @return mixed
//      */
//     private function rewritePhotoUrls($payload)
//     {
//         $localBase = rtrim(url('organogram/photo'), '/') . '/';

//         return $this->mapPhotoUrls($payload, $localBase);
//     }

//     /**
//      * @param  mixed  $value
//      * @return mixed
//      */
//     private function mapPhotoUrls($value, string $localBase)
//     {
//         if (is_array($value)) {
//             foreach ($value as $key => $item) {
//                 if ($key === 'avatar' && is_string($item)) {
//                     $value[$key] = $this->toLocalPhotoUrl($item, $localBase);
//                 } else {
//                     $value[$key] = $this->mapPhotoUrls($item, $localBase);
//                 }
//             }

//             return $value;
//         }

//         return $value;
//     }

//     private function toLocalPhotoUrl(string $avatar, string $localBase): string
//     {
//         $avatar = trim($avatar);
//         if ($avatar === '') {
//             return $avatar;
//         }

//         // Strip token query junk if present
//         $avatar = preg_replace('/([?&])mobiletoken=[^&]*/', '$1', $avatar) ?? $avatar;
//         $avatar = rtrim($avatar, '?&');

//         if (preg_match('#/(?:organogram|app/employee-tree)/photo/(\d+)#', $avatar, $m)) {
//             return $localBase . $m[1];
//         }

//         return $avatar;
//     }
// }
