<?php

use App\CadParent;
use App\CountrySource;
use App\DhlFuelSubcharge;
use App\FinishingAttribute;
use App\FinishingOption;
use App\FixCharge;
use App\Models\UsCustomerOrderLatestDetails;
use App\PendingApproval;
use App\PrintingLabourTime;
use App\ProjectCalculation;
use App\QueryChat;
use App\QueryDetailFinishing;
use App\QueryShipmentCost;
use App\Services\Odoo\ResPartnerService;
use App\State;
use App\UpsFuelSubcharge;
use App\UpsShipmentService;
use App\XmlLayout;
use App\XmlMachine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use App\Models\UsCustomerOrder;
use App\Models\User;
use App\Audit;
use App\Constants\FoldingFinishingIds;
use Illuminate\Support\Facades\Cache;
use App\Tag;
use App\QueryCad;
use App\Events\QueryStatusUpdateEvent;
use App\Holiday;
use App\Models\BusinessCompany;
use App\Models\Invoice;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsOrderMaterial;
use App\Jobs\PrepareExhibitionQuoteStatusWebhook;
use App\OrderSkuName;
use App\QuoteTag;
use Illuminate\Support\Facades\Http;
use App\Services\FirebaseStorageService;
use App\Services\Odoo\AccountMoveService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use TCG\Voyager\Models\Menu;
use TCG\Voyager\Models\MenuItem;

use App\Traits\GenerateEncodedToken;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

define('CHANNELS', [
    'estimate_update' => 'O5692462000001434057',
    'estimate_ceo_update' => 'O5692462000001434061'
]);

/** Department / role head emails (Cliq / approvals) */
if (!defined('SALES_SUPERVISOR_EMAIL')) {
    define('SALES_SUPERVISOR_EMAIL', 'sean.archer@print247.us');
}
if (!defined('ECOM_SALES_SUPERVISOR_EMAIL')) {
    define('ECOM_SALES_SUPERVISOR_EMAIL', 'chris.walker@print247.us');
}
if (!defined('LOGISTICS_MANAGER_EMAIL')) {
    define('LOGISTICS_MANAGER_EMAIL', 'logistics@print247.us');
}
if (!defined('DESIGN_MANAGER_EMAIL')) {
    define('DESIGN_MANAGER_EMAIL', 'tysonblake.design@print247.us');
}
if (!defined('IT_MANAGER_EMAIL')) {
    define('IT_MANAGER_EMAIL', 'it@print247.us');
}

// Define a global variable (not a constant)
$GLOBALS['CALCULATE_MICROTIME'] = [
    'start' => 0,
    'end' => 0
];

/**
 * Company disclaimer copy (single source of truth).
 * Add new keys here; render with print247DisclaimerHtml($key) in views.
 */
if (!function_exists('print247Disclaimers')) {
    function print247Disclaimers(): array
    {
        return [
            'social_media_authorization' => '"Print247.us is authorized to use the respective products and designs featured herein on its official social media platforms."',
        ];
    }
}

if (!function_exists('print247Disclaimer')) {
    function print247Disclaimer(string $key = 'social_media_authorization'): string
    {
        $text = print247Disclaimers()[$key] ?? '';

        return is_string($text) ? trim($text) : '';
    }
}

/** @deprecated Use print247Disclaimer() */
if (!function_exists('disclaimer')) {
    function disclaimer(string $key): string
    {
        return print247Disclaimer($key);
    }
}

/**
 * Subtle footer-safe HTML for artwork / design proof sheets.
 */
if (!function_exists('print247DisclaimerHtml')) {
    function print247DisclaimerHtml(string $key = 'social_media_authorization'): string
    {
        if (!checkUserRoles('developer')) {
            return '';
        }
        $text = print247Disclaimer($key);
        if ($text === '') {
            return '';
        }

        return '<p class="p247-disclaimer" role="note" style="letter-spacing:0;">'
            . '<span style="font-weight: 400 !important;">Disclaimer:</span> '
            . e($text)
            . '</p>';
    }
}

if (!function_exists('startMicroTimeCalculation')) {
    function startMicroTimeCalculation(): void
    {
        $GLOBALS['CALCULATE_MICROTIME']['start'] = microtime(true);
    }
}

if (!function_exists('endMicroTimeAndCalculate')) {
    function endMicroTimeAndCalculate(): float
    {
        $GLOBALS['CALCULATE_MICROTIME']['end'] = microtime(true);

        return ($GLOBALS['CALCULATE_MICROTIME']['end'] - $GLOBALS['CALCULATE_MICROTIME']['start']) * 1000; // ms
    }
}

if (!function_exists('current_app')) {
    function current_app(): array
    {
        $url = request()->url();
        if (strpos($url, "/admin/reports") !== false) {
            $currentUrl = url("/admin");
        } else {
            $parsedUrl = parse_url($url);
            $pathSegments = explode('/', $parsedUrl['path']);
            $adminIndex = array_search('admin', $pathSegments);
            $pathSegments = array_slice($pathSegments, 0, $adminIndex + 2);
            $currentUrl = $parsedUrl['scheme'] . '://' . $parsedUrl['host'] . implode('/', $pathSegments);
        }
        $allApps = menu('admin', '_json');
        $currentApp = [];
        foreach ($allApps as $app) {
            $currentAppURL = $app->children->count() ? $app->children[0]["href"] : $app["href"];;
            $allURLs = [$currentAppURL];
            if ($app->children->count()) {
                $childrenUrl = $app->children->pluck("href")->toArray();
                $allURLs = array_merge($allURLs, $childrenUrl);
            }
            if (in_array($currentUrl, $allURLs)) {
                $children = $app->children->map(function ($child) use ($currentUrl) {
                    return [
                        'url' => $child->href,
                        'title' => $child->title,
                        'icon' => $child->icon_class,
                        "active" => $currentUrl === $child->href
                    ];
                })->toArray();
                $currentApp = ["title" => $app["title"], "url" => $currentAppURL, "icon" => $app["icon_class"], "children" => $children];
                break;
            }
        }
        return $currentApp;
    }
}



if (!function_exists('all_apps')) {
    function all_apps(): array
    {
        $allApps = menu('admin', '_json');
        $apps = [];
        foreach ($allApps as $app) {
            $url = $app->children->count() ? $app->children[0]["href"] : $app["href"];
            $apps[] = ["title" => $app["title"], "url" => $url, "icon" => $app["icon_class"]];
        }
        return $apps;
    }
}

if (!function_exists('getFinishDisplayName')) {
    function getFinishDisplayName($name, $type)
    {
        $type = $type == 1 ? 2 : ($type == 2 ? 1 : $type);
        static $localFinishes = null;

        Cache::forget('finishes_display_names');


        if (is_null($localFinishes)) {
            // Store in cache for 1 day (86400 seconds)
            $localFinishes = Cache::remember('finishes_display_names_' . $type, 86400, function () use ($type) {
                $items = FinishingOption::where('file_type', $type)
                    ->select('name', 'display_name')
                    ->get();

                $processed = [];
                foreach ($items as $item) {
                    $lowercaseKey = strtolower(trim($item->name));
                    $processed[$lowercaseKey] = $item->display_name ?? $item->name;
                }

                return $processed;
            });
        }

        // --- Handle Array Input ---
        if (is_array($name)) {
            return array_map(function ($singleName) use ($localFinishes) {
                $searchKey = strtolower(trim($singleName));
                return $localFinishes[$searchKey] ?? $singleName;
            }, $name);
        }

        // --- Handle Single String Input ---
        $searchKey = strtolower(trim($name));
        return $localFinishes[$searchKey] ?? $name;
    }
}
if (!function_exists('checkAdminSettings')) {
    function checkAdminSettings($settingName)
    {
        $setting = DB::table("admin_settings")->where("name", $settingName)->first();
        return $setting ? $setting->status : 0;
    }
}

if (!function_exists('calculateApproveTime')) {
    function calculateApproveTime($pdf_created_at, $approve_created_at = null, $approve = null): string
    {
        $dates = [$pdf_created_at, date('Y-m-d H:i:s')];
        if ($approve) {
            $dates = [$pdf_created_at, $approve_created_at];
        }
        return calculateTime($dates);
    }
}
if (!function_exists('secondsToHms')) {
    function secondsToHms($seconds)
    {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $seconds = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    }
}

if (!function_exists('sendNotificationForStopProcessing')) {
    function sendNotificationForStopProcessing($plan_id)
    {
        $plan = ProjectCalculation::find($plan_id);
        $queryRef = $plan->quote->order_ref;
        $tokens = getFCMTokensFromUserIds([43, 54, 44, 17]);

        $notifyUser = "yes";
        $data = compact("notifyUser");

        sendFCMNotification("Query Stuck", "Query $queryRef Stuck in Processing", $tokens, $data);
    }
}

if (!function_exists('calculateTime')) {
    function calculateTime($dates): string
    {
        $count = count($dates);
        $working_hours = 0;
        for ($i = 0; $i < $count; $i += 2) {
            $start = $dates[$i];
            $end = $dates[$i + 1];
            $time = calculate($start, $end);
            $working_hours = $working_hours + $time;
        }
        $hours = floor($working_hours / 3600);
        $minutes = floor(($working_hours % 3600) / 60);
        $hours = $hours < 10 ? '0' . $hours : $hours;
        $minutes = $minutes < 10 ? '0' . $minutes : $minutes;
        return $hours . ':' . $minutes . ':00';
    }
}

if (!function_exists('calculate')) {
    function calculate($start, $end): int
    {
        $start_datetime = new \DateTime($start);
        $end_datetime = new \DateTime($end);

        $year = $start_datetime->format('Y');
        $month = $start_datetime->format('m');

        $calenderHoliday = DB::table('calendar_holidays')->where('month', $month)->where('year', $year)->first();
        $skip_dates = [];

        if ($calenderHoliday && $calenderHoliday->holidays_dates) {
            $arr = json_decode($calenderHoliday->holidays_dates);
            foreach ($arr as $day) {
                $date = $year . '-' . $month . '-' . $day;
                $skip_dates[] = $date;
            }
        }

        $working_hours = 0;
        $iteration = 0;
        $total_days = $start_datetime->diff($end_datetime)->days;

        while ($start_datetime <= $end_datetime) {
            if (!in_array($start_datetime->format('w'), [0]) && !in_array($start_datetime->format('Y-m-d'), $skip_dates)) {
                $office_start = clone $start_datetime;
                $office_start->setTime(8, 0, 0);

                $office_end = clone $start_datetime;
                $office_end->setTime(17, 0, 0);

                if ($iteration === 0) {
                    $office_start = clone $start_datetime;
                }

                if ($iteration === $total_days) {
                    $office_end = clone $end_datetime;
                }

                $working_hours += $office_end->getTimestamp() - $office_start->getTimestamp();
            }

            $start_datetime->modify('+1 day');
            $iteration++;
        }

        return $working_hours;
    }
}

if (!function_exists('getUserRoles')) {
    function getUserRoles()
    {
        $user = Auth::user();
        if (!$user) {
            return [];
        }
        $mainRole = $user->role->name;
        $userRoles = $user->roles->pluck('name')->toArray();
        return array_merge([$mainRole], $userRoles);
    }
}

if (!function_exists('timeDifference')) {
    function timeDifference($first_time, $second_time)
    {
        $datetime1 = new \DateTime($first_time);
        $datetime2 = new \DateTime($second_time);

        return $datetime2->diff($datetime1);
    }
}
if (!function_exists('buttonDynamic')) {
    function buttonDynamic($url, $name, $color, $iconClass, $additionalAttr = '')
    {
        $url = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $color = htmlspecialchars($color, ENT_QUOTES, 'UTF-8');
        $iconClass = htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8');
        $additionalAttr = htmlspecialchars($additionalAttr, ENT_QUOTES, 'UTF-8');

        // Return the HTML string with dynamic icon class
        return "<li><a class=\"buttonstatic\" style=\"background: $color;\" href=\"$url\" $additionalAttr><i class=\"$iconClass\"></i><span> $name</span></a></li>";
    }
}
if (!function_exists('buttonDynamicforModal')) {
    function buttonDynamicforModal($url, $name, $color, $iconClass, $additionalAttr = [], $style = '')
    {
        $url = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $color = htmlspecialchars($color, ENT_QUOTES, 'UTF-8');
        $iconClass = htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8');

        // Convert additional attributes to string
        $attributes = '';
        foreach ($additionalAttr as $key => $value) {
            $attributes .= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '" ';
        }

        // Inline styles
        $style = htmlspecialchars($style, ENT_QUOTES, 'UTF-8');
        $styleAttr = $style ? "style=\"background: $color; $style\"" : "style=\"background: $color;\"";

        // Return the HTML string
        return "<li><a class=\"buttonstatic\" href=\"$url\" $styleAttr $attributes><i class=\"$iconClass\"></i><span> $name</span></a></li>";
    }
}


if (!function_exists('selectedColumnsFromSingleArr')) {
    function selectedColumnsFromSingleArr($array, $columns)
    {
        $extracted = array_map(function ($column) use ($array) {
            return $array[$column] ?? null;
        }, $columns);

        return array_combine($columns, $extracted);
    }
}


if (!function_exists('moveYesToIndexOne')) {
    function moveYesToIndexOne(&$arr)
    {
        foreach ($arr as $key => $value) {
            if (strpos($value, 'Yes') !== false) {
                // Remove the element from its current position
                unset($arr[$key]);
                // Reindex the array to maintain sequential keys
                $arr = array_values($arr);
                // Add the "Yes" value to index 1
                array_splice($arr, 1, 0, $value);
                break;
            }
        }
    }
}


if (!function_exists('containsYes')) {
    function containsYes($array)
    {
        foreach ($array as $item) {
            if (strpos($item, 'Yes') !== false) {
                return true;
            }
        }
        return false;
    }
}


if (!function_exists('removeYes')) {
    function removeYes(&$array)
    {
        foreach ($array as $key => $value) {
            if (strpos($value, 'Yes') !== false) {
                unset($array[$key]);
            }
        }
        // Reindex the array to maintain sequential keys
        $array = array_values($array);
    }
}

if (!function_exists('getPercentagePrice')) {
    function getPercentagePrice($amount, $percent)
    {
        return $amount + ($amount * ($percent / 100));
    }
}

if (!function_exists('getPercentageOfPrice')) {
    function getPercentageOfPrice($amount, $custommylorbag = null)
    {
        //        if ($custommylorbag == 1) {
        //            return 250;
        //        }
        foreach (getAllPremiumPercentage() as $item) {
            if ($amount <= $item['to'] && $amount >= $item['from']) {
                return $item['percentage'];
            }
        }
        return null;
    }
}

if (!function_exists('getAllPremiumPercentage')) {
    function getAllPremiumPercentage()
    {
        $data = [];
        $percentage = 90;
        $minimumPercentage = 40;

        // URL se 'percentageadd' parameter lena
        $percentageAdd = isset($_GET['percentageadd']) ? (int)$_GET['percentageadd'] : 0;
        $percentage += $percentageAdd;

        $value = 0;

        // Pehle 3000 tak har 75 ka step
        while ($value < 3000) {
            $from = $value;
            $value += 75;
            $to = $value;

            $data[] = [
                'from' => $from,
                'to' => $to,
                'percentage' => max($percentage, $minimumPercentage)
            ];

            $percentage--;
        }

        // 3000 se 9990 tak har 233 ka step
        while ($value < 9990) {
            $from = $value;
            $value += 233;
            $to = $value;

            $data[] = [
                'from' => $from,
                'to' => $to,
                'percentage' => max($percentage, $minimumPercentage)
            ];

            $percentage--;
        }

        // Last range 9990 se 10000000 tak
        $data[] = [
            'from' => 9990,
            'to' => 10000000,
            'percentage' => max($percentage, $minimumPercentage)
        ];

        return $data;
    }
}

if (!function_exists('uploadLayoutFile')) {
    function uploadLayoutFile($link)
    {

        $filePath = storage_path("app/public");
        $response = Http::timeout(5)->get($link);
        $content = $response->body();

        $link = strstr($link, 'OUTPUT/');
        if ($link !== false) {
            $link = substr($link, strlen('OUTPUT/'));
        }
        //
        //        $directories = explode("/", $link);
        //        $directories = array_merge(["Layouts"], $directories);
        //
        //        $lastIndex = count($directories) - 1;
        //
        //        foreach ($directories as $index => $directory) {
        //            $filePath = "$filePath/$directory";
        //            if (!file_exists($filePath)) {
        //                $index !== $lastIndex ? mkdir($filePath, 0755, true) : touch($filePath);
        //            }
        //        }
        //
        //        file_put_contents($filePath, $content);

        return "Layouts/$link";
    }
}

if (!function_exists('placement_bbox_mm_from_ctm')) {
    /**
     * Axis-aligned bounding box in plan coordinates (mm, origin bottom-left, Y up)
     * for a placed object rectangle under the given 6-value CTM.
     */
    function placement_bbox_mm_from_ctm(float $w, float $h, string $ctm): array
    {
        $parts = preg_split('/\s+/', trim($ctm));
        if (count($parts) < 6) {
            return [0.0, $w, 0.0, $h];
        }
        $a = (float) $parts[0];
        $b = (float) $parts[1];
        $c = (float) $parts[2];
        $d = (float) $parts[3];
        $e = (float) $parts[4];
        $f = (float) $parts[5];
        $xs = [];
        $ys = [];
        foreach ([[0.0, 0.0], [$w, 0.0], [$w, $h], [0.0, $h]] as $corner) {
            $x = $corner[0];
            $y = $corner[1];
            $xs[] = $a * $x + $c * $y + $e;
            $ys[] = $b * $x + $d * $y + $f;
        }

        return [min($xs), max($xs), min($ys), max($ys)];
    }
}

if (!function_exists('layout_sample_region_rgb')) {
    /**
     * Average RGB inside the placed-object region (skips near-white and cut-line reds/greens).
     *
     * @param  resource  $img
     */
    function layout_sample_region_rgb($img, int $imgW, int $imgH, array $bboxMm, float $sheetWmm, float $sheetHmm): ?array
    {
        [$minX, $maxX, $minY, $maxY] = $bboxMm;
        $scaleX = $imgW / $sheetWmm;
        $scaleY = $imgH / $sheetHmm;
        $left = (int) floor($minX * $scaleX);
        $right = (int) ceil($maxX * $scaleX);
        $top = (int) floor($imgH - $maxY * $scaleY);
        $bottom = (int) ceil($imgH - $minY * $scaleY);
        $rw = max(1, $right - $left);
        $rh = max(1, $bottom - $top);
        $insetX = (int) ($rw * 0.22);
        $insetY = (int) ($rh * 0.22);
        $sx = $left + $insetX;
        $sy = $top + $insetY;
        $sw = max(1, $rw - 2 * $insetX);
        $sh = max(1, $rh - 2 * $insetY);
        $sx = max(0, min($sx, $imgW - 1));
        $sy = max(0, min($sy, $imgH - 1));
        $sw = min($sw, $imgW - $sx);
        $sh = min($sh, $imgH - $sy);
        $totalR = 0;
        $totalG = 0;
        $totalB = 0;
        $count = 0;
        $step = max(1, (int) floor(min($sw, $sh) / 40));
        for ($yy = $sy; $yy < $sy + $sh; $yy += $step) {
            for ($xx = $sx; $xx < $sx + $sw; $xx += $step) {
                $rgb = imagecolorat($img, $xx, $yy);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                if ($r > 248 && $g > 248 && $b > 248) {
                    continue;
                }
                if ($r > 190 && $g < 100 && $b < 100) {
                    continue;
                }
                if ($g > 160 && $r < 120 && $b < 120) {
                    continue;
                }
                $totalR += $r;
                $totalG += $g;
                $totalB += $b;
                $count++;
            }
        }
        if ($count === 0) {
            $cx = (int) ($sx + $sw / 2);
            $cy = (int) ($sy + $sh / 2);
            $rgb = imagecolorat($img, $cx, $cy);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;

            return [$r, $g, $b];
        }

        return [(int) round($totalR / $count), (int) round($totalG / $count), (int) round($totalB / $count)];
    }
}

if (!function_exists('layout_plan_fill_colors_from_sources')) {
    /**
     * One hex color per PlacedObject (same order as XML), from layout PNG bytes and CutSheetSize.
     *
     * @return array<int, string|null>  hex colors e.g. '#aabbcc'
     */
    function layout_plan_fill_colors_from_sources(\SimpleXMLElement $layoutEl, string $imageBody, string $cutSheetSize): array
    {
        $dims = preg_split('/[xÃ—\s]+/u', trim($cutSheetSize));
        $dims = array_values(array_filter($dims, static function ($v) {
            return $v !== '' && $v !== null;
        }));
        if (count($dims) < 2) {
            return [];
        }
        $sheetWmm = (float) $dims[0];
        $sheetHmm = (float) $dims[1];
        if ($sheetWmm <= 0 || $sheetHmm <= 0) {
            return [];
        }
        $img = @imagecreatefromstring($imageBody);
        if (!$img) {
            return [];
        }
        $imgW = imagesx($img);
        $imgH = imagesy($img);
        $out = [];
        foreach ($layoutEl->PlacedObject as $po) {
            $w = (float) ($po['Width'] ?? 0);
            $h = (float) ($po['Height'] ?? 0);
            if ($w <= 0 || $h <= 0) {
                $out[] = null;
                continue;
            }
            $regionRgbs = [];
            foreach ($po->Placement as $pl) {
                $ctm = (string) ($pl['CTM'] ?? '');
                if ($ctm === '') {
                    continue;
                }
                $bbox = placement_bbox_mm_from_ctm($w, $h, $ctm);
                $rgb = layout_sample_region_rgb($img, $imgW, $imgH, $bbox, $sheetWmm, $sheetHmm);
                if ($rgb !== null) {
                    $regionRgbs[] = $rgb;
                }
            }
            if ($regionRgbs === []) {
                $out[] = null;
                continue;
            }
            $sumR = 0;
            $sumG = 0;
            $sumB = 0;
            $n = count($regionRgbs);
            foreach ($regionRgbs as $rgb) {
                $sumR += $rgb[0];
                $sumG += $rgb[1];
                $sumB += $rgb[2];
            }
            $out[] = sprintf('#%02x%02x%02x', (int) round($sumR / $n), (int) round($sumG / $n), (int) round($sumB / $n));
        }
        imagedestroy($img);

        return $out;
    }
}


if (!function_exists('calculateWps')) {
    function calculateWps($weight, $quantity)
    {
        return array_map(function ($qty) use ($weight) {
            return ($weight * $qty) / 1000;
        }, $quantity);
    }
}

if (!function_exists('thicknessMicrons')) {
    function thicknessMicrons()
    {
        return [50, 70, 80, 90, 100, 110, 120, 130, 140, 150, 200];
    }
}

if (!function_exists('orderTypes')) {
    /**
     * Shared order type options + Bootstrap badge classes.
     *
     * @return array<string, array{label: string, badge: string}>
     */
    function orderTypes()
    {
        return [
            'Re Order' => [
                'label' => 'Re Order',
                'badge' => 'badge-info',
            ],
            'Scratch' => [
                'label' => 'Scratch',
                'badge' => 'badge-success',
            ],
            'Date Change' => [
                'label' => 'Date Change',
                'badge' => 'badge-warning',
            ],
            'Design Proof' => [
                'label' => 'Design Proof',
                'badge' => 'badge-primary',
            ],
        ];
    }
}

if (!function_exists('orderTypeBadgeClass')) {
    function orderTypeBadgeClass($orderType)
    {
        $orderType = trim((string) $orderType);
        $types = orderTypes();

        return $types[$orderType]['badge'] ?? 'badge-default';
    }
}

if (!function_exists('getDifferenceInHours')) {
    function getDifferenceInHours($startTime, $endTime)
    {
        $start = new DateTime($startTime);
        $end = new DateTime($endTime);

        $interval = $start->diff($end);

        $hours = $interval->h + ($interval->days * 24);
        $minutes = $interval->i;

        $message = "";
        if ($hours > 0) {
            $message .= "$hours h";
            if ($minutes > 0) {
                $message .= " $minutes min";
            }
        } else {
            $message .= "$minutes min";
        }

        return $message;
    }
}
if (!function_exists('isAjaxRequest')) {
    function isAjaxRequest()
    {
        $request = request();

        // Current request object (works for internal Kernel sub-requests from API/Cliq)
        if ($request->ajax() || $request->wantsJson() || $request->expectsJson()) {
            return true;
        }

        // Classic AJAX header on PHP globals
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            return true;
        }

        // Direct API route calls
        if ($request->is('api/*') || $request->is('api')) {
            return true;
        }

        return false;
    }
}

if (!function_exists('isWeekendInRange')) {
    function isWeekendInRange($startDate, $endDate)
    {
        $start = new \DateTime($startDate);
        $end = new \DateTime($endDate);
        $interval = new \DateInterval('P1D');
        $period = new \DatePeriod($start, $interval, $end->add($interval));

        $status = false;
        foreach ($period as $date) {
            $dayOfWeek = $date->format('N');
            if ($dayOfWeek == 6 || $dayOfWeek == 7) {
                $status = true;
                break;
            }
        }
        return $status;
    }
}
if (!function_exists('onlyPricingFinishIds')) {
    function onlyPricingFinishIds()
    {
        return [FoldingFinishingIds::CIP_PRINTING, FoldingFinishingIds::DIE_MAKING, FoldingFinishingIds::STRIPING];
    }
}
if (!function_exists('additionalTagsQuery')) {
    function additionalTagsQuery($response_type = '')
    {
        $tags = [
            "Food Packaging" => "#4E598C",
            "Sample" => "#F28123",
            //some color strong red color
        ];
        if (checkUserRoles("developer")) {
            $tags["Developer Testing"] = "#000000";
            $tags["Exhibition"] = "#8B0000";
            $tags["Champs Las Vegas August 2026"] = "#636940";
        }
        if (str_contains($response_type, 'all_tags')) {
            $tagsWithDefaultColors = [
                "Trade Show" => "#e74c3c",
                "Ecommerce" => "#3498db",
                "Revive Customer" => "#9b59b6",
                "Reprint" => "#79A70A",
                "Canada" => "#2ecc71",
                "Colorwing" => "#1abc9c"
            ];
            $tags = array_merge($tags, $tagsWithDefaultColors);
        }
        if (str_contains($response_type, 'with_colors')) {
            return $tags;
        }
        return array_keys($tags);
    }
}
if (!function_exists('getTagsFromQuery')) {
    function getTagsFromQuery($query, $keys = false)
    {
        $customerZohoTags = json_decode(@$query->customer->zoho_tags) ?? [];
        $customerLeadSource = @$query->customer->zoho_lead_source;
        $eComTag =
            (is_array(@$customerZohoTags) && in_array('e-commerce', $customerZohoTags)) ||
            in_array($customerLeadSource, ['Ecommerce', 'Trade Show', 'Chat']);
        $tradeShowTag = $customerLeadSource == 'Trade Show';
        $receiveCustomerTag = @$query->david_special_entry == 'Revive Customer';
        $rePrintTag = @$query->tags == 1;
        $canadaTag =
            (!empty($query->customer->address) &&
                str_contains(strtolower(@$query->customer->address), 'canada')) ||
            @$query->customer->country_id == 3;
        $colorwingTag = @$query->customer->company_id == 2;

        $ribbbonTags = [];

        if ($tradeShowTag) {
            $ribbbonTags['T'] = 'Trade Show';
        } elseif ($eComTag) {
            $ribbbonTags['E'] = 'Ecommerce';
        }
        if ($receiveCustomerTag) {
            $ribbbonTags['RC'] = 'Revive Customer';
        }
        if ($rePrintTag) {
            $ribbbonTags['Reprint'] = 'Reprint';
        }
        if ($canadaTag) {
            $ribbbonTags['Canada'] = 'Canada';
        }
        if ($colorwingTag) {
            $ribbbonTags['Colorwing'] = 'Colorwing';
        }
        $queryTagNames = json_decode(@$query->tag_names) ?: [];
        if (is_array($queryTagNames) && in_array(getQuoteChangeRequestTagName(), $queryTagNames, true)) {
            $ribbbonTags['QCR'] = 'Quote Change Request';
        }
        if ($keys) {
            return $ribbbonTags;
        }
        return array_values($ribbbonTags);
    }
}

if (!function_exists('additionalTagColor')) {
    function additionalTagColor($tagName)
    {
        $tags = additionalTagsQuery('all_tags_with_colors');
        if (array_key_exists($tagName, $tags)) {
            return $tags[$tagName];
        } else {
            return "#000000";
        }
    }
}
if (!function_exists('mylarSpotOptions')) {
    function mylarSpotOptions()
    {
        return [
            "2.2 mm Inner & 6 mm Outer",
            "4 mm Inner & 6 mm Outer",
            "5 mm Inner & 5.2 mm Outer",
            "5 mm Inner & 7 mm Outer",
            "5.5 mm Inner & 8 mm Outer",
            "6 mm Inner & 19 mm Outer",
            "8 mm Inner & 10 mm Outer",
            "8.2 mm Inner & 9.5 mm Outer",
            "8.6 mm Inner & 10.3 mm Outer",
            "8.6 mm Inner & 10.5 mm Outer",
            "8.6 mm Inner & 10.5 mm Outer",
            "8.6 mm Inner & 10.5 mm Outer",
            "9.6 mm Inner & 11.5 mm Outer",
            "9.6 mm Inner & 13.5 mm Outer",
            "10 mm Inner & 11.5 mm Outer",
            "10 mm Inner & 11.8 mm Outer",
            "10mm Inner & 12 mm Outer",
            "13 mm Inner & 15.5 mm Outer",
            "13 mm Inner & 17 mm Outer",
            "15 mm Inner & 17 mm Outer",
            "16 mm Inner & 18.5 mm Outer",
            "16 mm Inner & 20 mm Outer",
            "20 mm Inner & 22.5 mm Outer",
            "20 mm Inner & 24 mm Outer",
            "22 mm Inner & 25 mm Outer",
            "30 mm Inner & 34.5 mm Outer",
            "33 mm Inner & 36.5 mm Outer",
            "40 mm Inner & 43.5 mm Outer"
        ];
    }
}
if (!function_exists('UpdateColors')) {
    function UpdateColors($record, $finishIds)
    {
        $colors = 0;

        $addOnlyPricingFinishes = [];

        foreach ($finishIds as $finishName => $finishId) {

            if ($finishId == FoldingFinishingIds::WHITE || $finishId == FoldingFinishingIds::DROPOFF_UV) {
                $addOnlyPricingFinishes[] = FoldingFinishingIds::CIP_PRINTING;
                $colors = $colors + 1;
            }
            if ($finishId == FoldingFinishingIds::CMYK4_0 || $finishId == FoldingFinishingIds::CMYK4_4) {
                $addOnlyPricingFinishes[] = FoldingFinishingIds::CIP_PRINTING;
                $colors = $colors + 4;
            }
            if ($finishId == FoldingFinishingIds::PANTONE) {
                $colors = $colors + $record->color;
            }

            if ($finishId == FoldingFinishingIds::DIE_CUTTING) {
                $addOnlyPricingFinishes[] = FoldingFinishingIds::STRIPING;
                $addOnlyPricingFinishes[] = FoldingFinishingIds::DIE_MAKING;
            }
        }
        $record->no_of_color = $colors;
        QueryDetailFinishing::whereIn('finishing_id', onlyPricingFinishIds())->whereNotIn('finishing_id', $addOnlyPricingFinishes)->where('query_detail_id', $record->id)->delete();

        foreach ($addOnlyPricingFinishes as $finishId) {
            $finishing = QueryDetailFinishing::where('query_detail_id', $record->id)->where('finishing_id', $finishId)->first() ?? new QueryDetailFinishing();
            $finishing->finishing_id = $finishId;
            $finishing->value = null;
            $finishing->query_detail_id = $record->id;
            $finishing->save();
        }
    }
}
if (!function_exists('queryDetailColumns')) {
    function queryDetailColumns()
    {
        $columns = Schema::getColumnListing('us_customer_order_latest_details'); // Fetch all column names

        return collect($columns)
            ->reject(function ($column) {
                return $column === 'order_no'; // Remove "order_no"
            })
            ->values() // Reset the array keys
            ->toArray();
        //        return $filteredColumns;
    }
}
if (!function_exists('getColumnsForQuoteVersions')) {
    function getColumnsForQuoteVersions()
    {
        $columns = Schema::getColumnListing('quote_versions');
        return collect($columns)
            ->reject(function ($column) {
                return $column === 'id'
                    || $column === 'created_at'
                    || $column === 'updated_at'
                    || $column === 'query_detail_id'
                    || $column === 'quote_by'
                    || $column === 'discuss_with_ceo'
                    || $column === 'approved'
                    || $column === 'sale_rep_id'
                    || $column === 'customer_id';
            })
            ->values() // Reset the array keys
            ->toArray();
    }
}

if (!function_exists('changeApprovedStatusInQuoteVersion')) {
    function changeApprovedStatusInQuoteVersion($queryDetailId, $status)
    {
        if ($status == 0) {
            DB::table('quote_versions')->where('query_detail_id', $queryDetailId)->update(['approved' => 0]);
        } else {
            $latestVersion = DB::table('quote_versions')->where('query_detail_id', $queryDetailId)->orderBy('id', 'desc')->first();
            if ($latestVersion) {
                DB::table('quote_versions')->where('id', $latestVersion->id)->update(['approved' => $status]);
            }
        }
    }
}
if (!function_exists('createNewVersionForQuote')) {
    function createNewVersionForQuote($detailId)
    {
        $columns = getColumnsForQuoteVersions();
        $newVersion = DB::table('us_customer_order_latest_details')
            ->select(array_merge($columns, [
                DB::raw('id as query_detail_id'),
                DB::raw('NOW() as created_at'),
                DB::raw('NOW() as updated_at')
            ]))
            ->where('id', $detailId)
            ->first();
        $query = UsCustomerOrderLastest::find($newVersion->us_customer_order_id);
        if ($query) {
            $newVersion->quote_by = $query->quote_by;
            $newVersion->discuss_with_ceo = $query->discuss_with_ceo ? 1 : 0;
            $newVersion->customer_id = $query->customer_id;
            $newVersion->sale_rep_id = $query->sale_representative_id;
            DB::table('quote_versions')->insert((array)$newVersion);
        }
    }
}
if (!function_exists('getPrices5PercentLessForUsKamori')) {
    function getPrices5PercentLessForUsKamori($prices)
    {
        $temporaryPrices = $prices;
        foreach (array_keys($prices) as $machine) {
            if (strpos($machine, "US_Komori") !== false) {
                $price = $prices[$machine];
                $price5PercentLess = $price * 0.95;
                $temporaryPrices[$machine] = $price5PercentLess;
            }
        }
        return $temporaryPrices;
    }
}

if (!function_exists('qrRedirectDomain')) {
    function qrRedirectDomain()
    {
        return "https://qr.verisys.us";
    }
}
if (!function_exists('checkIfOldNewValuesSame')) {
    function checkIfOldNewValuesSame($oldValues, $newValues)
    {
        $change = false;
        if (is_array($oldValues) && is_array($newValues)) {
            foreach ($oldValues as $key => $old) {
                if ($old != @$newValues[$key]) {
                    $change = true;
                    break;
                }
            }
        }
        return $change;
    }
}

if (!function_exists('checkUserRoles')) {
    function checkUserRoles(...$roles)
    {

        $user = Auth::user();

        if ($user) {
            //            if (in_array($user->id, [43, 44])) {
            //                $authUser = Cache::get('new_auth_user');
            ////                \Log::info($authUser);
            ////                \Log::info('$authUser');
            //                if (!$authUser) {
            //                    $authUser = $user;
            //                    Cache::put('new_auth_user', $authUser, now()->addMinutes(60));
            //
            //                }
            //                $user = $authUser;
            //            }
            return $user->hasRole($roles);
        } else {
            return false;
        }
    }
}
if (!function_exists('getInitialsOrName')) {
    function getInitialsOrName($input)
    {
        $words = explode(' ', trim($input));

        if (count($words) === 1) {
            return $words[0]; // Return the full name if it's a single word
        }

        $initials = '';
        foreach ($words as $word) {
            $initials .= strtoupper($word[0]);
        }

        return $initials;
    }
}
if (!function_exists('getActualMachineName')) {
    function getActualMachineName($machineName)
    {
        $machineName = str_replace("_individual", "", $machineName);
        $machineName = str_replace("_gang", "", $machineName);
        $lastUnderscorePos = strrpos($machineName, '_');

        if ($lastUnderscorePos !== false) {
            $after = substr($machineName, $lastUnderscorePos + 1);
            if (ctype_digit($after)) {
                $machineName = substr($machineName, 0, $lastUnderscorePos);
            }
        }
        return $machineName;
    }
}
if (!function_exists('messageFormatForQuery')) {
    function messageFormatForQuery($query, $status, $pricingLink = false)
    {
        $isCommercial = $query->getTable() != "us_customer_order_latests";
        $refNo = $query->order_ref;
        $customerName = @$query->customer->company_name;
        $saleRep = @$query->sale_represent->name;
        $column = $isCommercial ? "project_name" : "job_name";
        $jobName = implode(", ", $query->order_Detail->pluck($column)->toArray());
        $jobName = strlen($jobName) > 30 ? substr($jobName, 0, 26) . "..." : $jobName;
        $message = "*RFQ*: $refNo\n*Sale Representative*: $saleRep\n*Customer*: $customerName\n*Job Name*: $jobName\n*Status*: $status";
        // if ($pricingLink) {
        //     $link = url("admin/us-customer-order-latests/calculate_price/web/{$query->id}/edit");
        //     $message .= "\n$link";
        // }
        return $message;
    }
}
if (!function_exists('messageFormatForExWorkPricing')) {
    function messageFormatForExWorkPricing($invoice)
    {
        $isCommercial = $invoice->invoice_type == 1;
        $refNo = $invoice->inv_ref;
        $customerName = @$invoice->customer->company_name;
        $saleRep = @$invoice->sale_person_name->name;
        $jobName = implode(", ", $invoice->estimate_detail->pluck("heading")->toArray());
        $jobName = strlen($jobName) > 30 ? substr($jobName, 0, 26) . "..." : $jobName;
        $status = "Awaiting Shipping Rate";
        $message = "*Estimate Invoice*: $refNo\n*Sale Representative*: $saleRep\n*Customer*: $customerName\n*Job Name*: $jobName\n*Status*: $status";
        $link = url("admin/us-estimate-invoice/{$invoice->id}/edit");
        $message .= "\n$link";
        return $message;
    }
}
if (!function_exists('areArraysIdentical')) {
    function areArraysIdentical($array1, $array2)
    {
        // Check if both inputs are arrays
        if (!is_array($array1) || !is_array($array2)) {
            return $array1 === $array2;
        }

        // Check if arrays have the same number of elements
        if (count($array1) !== count($array2)) {
            return false;
        }

        // Sort arrays by keys to ensure consistent comparison
        ksort($array1);
        ksort($array2);

        // Compare keys
        if (array_keys($array1) !== array_keys($array2)) {
            return false;
        }

        // Recursively compare each element
        foreach ($array1 as $key => $value) {
            // If element is an array, recursively compare
            if (is_array($value)) {
                if (!is_array($array2[$key])) {
                    return false;
                }

                if (!areArraysIdentical($value, $array2[$key])) {
                    return false;
                }
            } // If element is not an array, directly compare values
            else if ($value !== $array2[$key]) {
                return false;
            }
        }

        return true;
    }
}
if (!function_exists('modulesForApprovals')) {
    function modulesForApprovals()
    {
        return [
            "query" => ["key" => "query", "name" => "Query", "color" => "#47c900"],
            "invoice" => ["key" => "invoice", "name" => "Invoice", "color" => "#1cb7e6"],
            "pdf" => ["key" => "pdf", "name" => "Artwork", "color" => "#c9ae2b"],
            "order" => ["key" => "pdf", "name" => "Order", "color" => "#6b50d2"],
        ];
        //        return ["query" => "Query", "invoice" => "Invoice", "pdf" => "Artwork"];
    }
}
if (!function_exists('dieLineAccessForQuery')) {
    function dieLineAccessForQuery($user_id = null)
    {
        //        if(Auth::user()->id == 54){
        //            return false;
        //        }
        if ($user_id) {
            $user = User::find($user_id);
            return $user->hasRole(["admin", "sales"]);
        }
        //        return checkUserRoles("dieline-in-query");
        return checkUserRoles("admin", "sales");
    }
}
if (!function_exists('ddWithUserId')) {
    function ddWithUserId($ids, ...$debugData)
    {
        if (is_array($ids) || is_int($ids)) {
            $ids = is_array($ids) ? $ids : [$ids];
            $user = Auth::user();
            if ($user && in_array($user->id, $ids)) {
                if ($debugData) {
                    foreach ($debugData as $data) {
                        dump($data);
                    }
                    dd();
                }
            }
        }
    }
}

if (!function_exists('dumpWithUserId')) {
    function dumpWithUserId($ids, ...$debugData)
    {
        if (is_array($ids) || is_int($ids)) {
            $ids = is_array($ids) ? $ids : [$ids];
            $user = Auth::user();
            if (!$user || in_array($user->id, $ids)) {
                if ($debugData) {
                    foreach ($debugData as $data) {
                        dump($data);
                    }
                }
            }
        }
    }
}

if (!function_exists('artworkLinkAndServer')) {
    function artworkLinkAndServer($sourceFile)
    {

        if (strpos($sourceFile, "pos.biztekapps.com") !== false) {
            $searchString = "http://pos.biztekapps.com:8080/";
            $sName = "pos";
        } elseif (strpos($sourceFile, "imp.biztekapps.us") !== false) {
            $searchString = "http://imp.biztekapps.us/";
            $sName = "imp";
        } elseif (strpos($sourceFile, "imp1.biztekapps.us") !== false) {
            $searchString = "http://imp1.biztekapps.us/";
            $sName = "imp1";
        } elseif (strpos($sourceFile, "imp3.biztekapps.us") !== false) {
            $searchString = "http://imp3.biztekapps.us/";
            $sName = "imp3";
        } else {
            return [false, false];
        }

        $link = str_replace($searchString, "", $sourceFile);
        return [$link, $sName];
    }
}
if (!function_exists('queryTags')) {
    function queryTags()
    {
        return Tag::all();
    }
}
if (!function_exists('getCustomerInvoices')) {
    function getCustomerInvoices($customer_id)
    {
        if (!$customer_id) {
            return collect();
        }

        return \App\Models\Invoice::where('status', 2)
            ->where('customer_id', $customer_id)
            ->orderByDesc('id')
            ->get();
    }
}
if (!function_exists('getCartonNo')) {
    function getCartonNo($detailID, $cartonNo, $combinations)
    {
        $count = 0;
        foreach ($combinations as $key => $comb) {
            if ($key <= $detailID) {
                if ((int)$key === (int)$detailID) {
                    $count += (int)$cartonNo;
                } else {
                    $count += (int)$comb["cartons"];
                }
            }
        }
        return $count;
    }
}
if (!function_exists('limitString')) {
    function limitString($str)
    {
        if (strlen($str) > 120) {
            return substr($str, 0, 110) . ' etc';
        }
        return $str;
    }
}
if (!function_exists('getOdooStates')) {
    function getOdooStates()
    {
        return [
            'AL' => 9,
            'AK' => 10,
            'AZ' => 11,
            'AR' => 12,
            'CA' => 13,
            'CO' => 14,
            'CT' => 15,
            'DE' => 16,
            'DC' => 17,
            'FL' => 18,
            'GA' => 19,
            'HI' => 20,
            'ID' => 21,
            'IL' => 22,
            'IN' => 23,
            'IA' => 24,
            'KS' => 25,
            'KY' => 26,
            'LA' => 27,
            'ME' => 28,
            'MT' => 29,
            'NE' => 30,
            'NV' => 31,
            'NH' => 32,
            'NJ' => 33,
            'NM' => 34,
            'NY' => 35,
            'NC' => 36,
            'ND' => 37,
            'OH' => 38,
            'OK' => 39,
            'OR' => 40,
            'MD' => 41,
            'MA' => 42,
            'MI' => 43,
            'MN' => 44,
            'MS' => 45,
            'MO' => 46,
            'PA' => 47,
            'RI' => 48,
            'SC' => 49,
            'SD' => 50,
            'TN' => 51,
            'TX' => 52,
            'UT' => 53,
            'VT' => 54,
            'VA' => 55,
            'WA' => 56,
            'WV' => 57,
            'WI' => 58,
            'WY' => 59,
            'AS' => 60,
            'FM' => 61,
            'GU' => 62,
            'MH' => 63,
            'MP' => 64,
            'PW' => 65,
            'PR' => 66,
            'VI' => 67,
            'AA' => 68,
            'AE' => 69,
            'AP' => 70,
        ];
    }
}

if (!function_exists('get_odoo_id')) {
    function get_odoo_id()
    {
        $ids = range(6174, 6227);
        $final_id = false;
        foreach ($ids as $id) {
            $customer = DB::table("customers")->where("odoo_id", $id)->first();
            if (!$customer) {
                $final_id = $id;
                break;
            }
        }
        return $final_id;
    }
}

if (!function_exists('pluralize')) {
    function pluralize($word)
    {
        // Common pluralization rules
        $pluralRules = [
            '/(quiz)$/i' => "$1zes",
            '/^(ox)$/i' => "$1en",
            '/([m|l])ouse$/i' => "$1ice",
            '/(matr|vert|ind)(ix|ex)$/i' => "$1ices",
            '/(x|ch|ss|sh)$/i' => "$1es",
            '/([^aeiouy]|qu)y$/i' => "$1ies",
            '/(hive)$/i' => "$1s",
            '/(?:([^f])fe|([lr])f)$/i' => "$1$2ves",
            '/sis$/i' => "ses",
            '/([ti])um$/i' => "$1a",
            '/(buffal|tomat)o$/i' => "$1es",
            '/(bu)s$/i' => "$1ses",
            '/(alias|status)$/i' => "$1es",
            '/(octop|vir)us$/i' => "$1i",
            '/(ax|test)is$/i' => "$1es",
            '/s$/i' => "s",
            '/$/' => "s"
        ];

        // Iterate over each rule and apply the plural form if the pattern matches
        foreach ($pluralRules as $pattern => $replacement) {
            if (preg_match($pattern, $word)) {
                return preg_replace($pattern, $replacement, $word);
            }
        }

        // Default rule (if no patterns match, just add "s")
        return $word . 's';
    }
}

if (!function_exists('is_dev')) {
    function is_dev($param = 1, $role = "admin")
    {
        if (Auth::user()->hasRole($role)) {
            return array_key_exists("dev", $_REQUEST) && $_REQUEST["dev"] == $param;
        } else {
            return false;
        }
    }
}

if (!function_exists('getModulesPendingIds')) {
    function getModulesPendingIds($module = "")
    {
        return PendingApproval::where("module", $module)->where("status", 0)->where("status_name", "!=", "Invoice Adjustment")->pluck("module_id")->toArray();
    }
}

if (!function_exists('appendChat')) {
    function appendChat($module, $module_id = null)
    {
        $user = Auth::user();
        $device_token = $user->fcm_device_token;
        $user_id = Auth::user()->id;
        $chat = \App\Comment::where("module_type", $module)->where("module_id", $module_id)->get();
        $allUsers = DB::table('users')->where('is_active', 1)->select("id", "name", "avatar")->get();
        return view("vendor.voyager.comments-view", compact('module', 'module_id', 'user_id', 'allUsers', 'chat', 'device_token'))->render();
    }
}

if (!function_exists('color_change')) {
    function color_change($val1, $val2)
    {
        $color = "";
        if ($val2 == 0 || $val1 == 0) {
        } else {
            if ($val1 < $val2) {
                $color = "green";
            } elseif ($val2 < $val1) {
                $color = "red";
            }
        }
        return $color;
    }
}


if (!function_exists('dateFilters')) {
    function dateFilters()
    {
        $end_date = date('Y-m-d H:i:s');
        $iTdept = [];
        if (checkUserRoles("admin")) {
            $iTdept = [
                "last_5_days" => [date("Y-m-d 00:00:00", strtotime("-5 days")), $end_date],
                "last_10_days" => [date("Y-m-d 00:00:00", strtotime("-10 days")), $end_date],
                "last_15_days" => [date("Y-m-d 00:00:00", strtotime("-15 days")), $end_date],
            ];
            if (checkUserRoles('developer')) {
                $iTdept = array_merge(["last_2_days" => [date("Y-m-d 00:00:00", strtotime("-2 days")), $end_date]], $iTdept);
                // ddWithUserId(43,$iTdept);
            }
        }

        return array_merge($iTdept, [
            "last_30_days" => [date("Y-m-d 00:00:00", strtotime("-30 days")), $end_date],
            "this_month" => [date('Y-m-01 00:00:00'), $end_date],
            "last_month" => [
                date("Y-m-01 00:00:00", strtotime("first day of -1 month")),
                date("Y-m-t 23:59:59", strtotime("first day of -1 month")),
            ],
            "last_2_month" => [date("Y-m-d 00:00:00", strtotime("-2 months")), $end_date],
            "last_3_month" => [date("Y-m-d 00:00:00", strtotime("-3 months")), $end_date],
            "last_6_month" => [date("Y-m-d 00:00:00", strtotime("-6 months")), $end_date],
            "this_year" => [date("Y-01-01 00:00:00"), $end_date],
            "last_year" => [date("Y-01-01 00:00:00", strtotime("-1 year")), date("Y-12-31 23:59:59", strtotime("-1 year"))],
            "all" => ["1970-01-01 00:00:00", "9999-12-31 23:59:59"]
        ], dateFilterNamedMonths());
    }
}

if (!function_exists('dateFilterNamedMonths')) {
    /**
     * Last 6 calendar months as named keys (september_2026 => [from, to]).
     * Shown in the Date Range dropdown after "Custom".
     */
    function dateFilterNamedMonths(): array
    {
        $namedMonths = [];
        for ($i = 1; $i <= 6; $i++) {
            $monthTs = strtotime("first day of -{$i} month");
            $key = strtolower(date('F', $monthTs)) . '_' . date('Y', $monthTs);
            $namedMonths[$key] = [
                date('Y-m-01 00:00:00', $monthTs),
                date('Y-m-t 23:59:59', $monthTs),
            ];
        }

        return $namedMonths;
    }
}
if (!function_exists('supportTicketModules')) {
    function supportTicketModules(): array
    {
        return ['RFQ', 'Invoice', 'Order', 'Payment', 'Other'];
    }
}
if (!function_exists('checkArrayEqual')) {
    function checkArrayEqual($arr1, $arr2)
    {
        $equal = is_array($arr1) && is_array($arr2);
        if ($equal) {
            foreach ($arr1 as $key => $valArr) {
                if ($equal) {
                    if (array_key_exists($key, $arr2)) {
                        foreach ($valArr as $subKey => $val) {
                            if ($val != $arr2[$key][$subKey]) {
                                $equal = false;
                                break;
                            }
                        }
                    } else {
                        $equal = false;
                        break;
                    }
                } else {
                    break;
                }
            }
        }
        return $equal;
    }
}

if (!function_exists('hasLinkedQuote')) {
    /**
     * Fresh model lookup — do not rely on eager-loaded / stale relation state.
     */
    function hasLinkedQuote($queryDetailId): bool
    {
        if (empty($queryDetailId)) {
            return false;
        }

        $detail = UsCustomerOrderLatestDetails::find($queryDetailId);

        return $detail ? (bool) $detail->has_linked_quote : false;
    }
}

if (!function_exists('ecommerceSaleRepIds')) {
    /**
     * User IDs with primary or secondary role e_com_user.
     *
     * @return list<int>
     */
    function ecommerceSaleRepIds(): array
    {
        return \App\Models\User::where(function ($q) {
            $q->whereHas('role', function ($r) {
                $r->where('name', 'e_com_user');
            })->orWhereHas('roles', function ($r) {
                $r->where('name', 'e_com_user');
            });
        })->pluck('id')->map(function ($id) {
            return (int) $id;
        })->unique()->values()->all();
    }
}

if (!function_exists('updateCustomerEligibleForConversion')) {
    /**
     * Recalculate customers.eligible_for_conversion from active invoice payments.
     * 0 = no active payments
     * 1 = has payment(s) on non-sample invoice(s)
     * 2 = payments only on sample invoice(s)
     *
     * Gates: bd_id null/0, created_at >= 2026-10-01, sale_representative in ecommerceSaleRepIds().
     * Call after payment add / delete.
     */
    function updateCustomerEligibleForConversion($customerId): void
    {
        $customerId = (int) $customerId;
        if ($customerId <= 0) {
            return;
        }

        if (!\Illuminate\Support\Facades\Schema::hasColumn('customers', 'eligible_for_conversion')) {
            \Illuminate\Support\Facades\Schema::table('customers', function ($table) {
                $table->unsignedTinyInteger('eligible_for_conversion')->default(0)->index()->after('id');
            });
        }

        $customer = \Illuminate\Support\Facades\DB::table('customers')
            ->where('id', $customerId)
            ->whereNull('deleted_at')
            ->first(['id', 'bd_id', 'created_at', 'sale_representative']);

        // Only for customers with no BD assigned (bd_id null or 0)
        if (!$customer || (int) ($customer->bd_id ?? 0) > 0) {
            return;
        }

        // Only customers created on/after October 2026
        // $createdAt = $customer->created_at ? \Carbon\Carbon::parse($customer->created_at) : null;
        // if (!$createdAt || $createdAt->lt('2026-10-01')) {
        //     return;
        // }

        // Only when current sale_representative is an e_com_user
        $saleRepId = (int) ($customer->sale_representative ?? 0);
        if ($saleRepId < 1 || !in_array($saleRepId, ecommerceSaleRepIds(), true)) {
            return;
        }
        $hasAnyPaymentBeforeOctober = DB::table('invoice_payment_heads')
            ->where('customer_id', $customerId)
            ->where('date', '<', '2026-10-01')
            ->where('total_amount', '>', 0)
            ->whereNull('deleted_at')
            ->exists();
        if ($hasAnyPaymentBeforeOctober) {
            return;
        }

        $paidInvoiceSamples = DB::table('invoices as inv')
            ->join('us_customer_account_payment_status_detail as pd', function ($join) {
                $join->on('pd.invoice_id', '=', 'inv.id')
                    ->where('pd.amount', '>', 0)
                    ->whereNull('pd.deleted_at');
            })
            ->where('inv.customer_id', $customerId)
            ->whereNull('inv.deleted_at')
            ->where('inv.status', 2)
            ->distinct()
            ->pluck('inv.sample');

        if ($paidInvoiceSamples->isEmpty()) {
            $value = 0; // no active invoice payments
        } elseif ($paidInvoiceSamples->contains(function ($sample) {
            return (int) $sample !== 1; // null/0 = non-sample
        })) {
            $value = 1; // non-sample invoice payment(s)
        } else {
            $value = 2; // sample invoice payment(s) only
        }

        \Illuminate\Support\Facades\DB::table('customers')
            ->where('id', $customerId)
            ->where(function ($q) {
                $q->whereNull('bd_id')->orWhere('bd_id', 0);
            })
            ->update(['eligible_for_conversion' => $value]);
    }
}

if (!function_exists('getExtraFinishesFromQueryDetail')) {

    function getExtraFinishesFromQueryDetail($detail)
    {

        $var = NULL;
        if (is_array($detail->glass)) {
            $glass = $detail->glass;
        } else {
            $glass = json_decode($detail->glass, true);
        }
        if (empty($glass)) {
            $glass = array($var);
        }
        if (@$detail->extra_finishes) {
            if (is_array($detail->extra_finishes)) {
                $extra_finishes = $detail->extra_finishes;
            } else {
                $extra_finishes = json_decode($detail->extra_finishes, true);
            }
        } else {
            $extra_finishes = array();
        }

        if (empty($extra_finishes)) {
            $extra_finishes = array($var);
        }


        $a = array_merge($glass, $extra_finishes);
        $a = array_filter($a);
        $a = array_values($a);

        $finishes = "";
        foreach ($a as $keycheck => $check) {
            if ($keycheck == 0) {
                $finishes = $check;
            } else {
                $finishes = $finishes . " + " . $check;
            }
        }

        return $finishes;
    }
}

if (!function_exists('getMaterialFromQueryDetail')) {

    function getMaterialFromQueryDetail($detail)
    {

        $material = $detail->material;
        if (!$material) {
            $material = DB::table('us_order_materials')->where('id', $detail->board_id)->first();
        }
        return $material->product_name ?? "";
    }
}
if (!function_exists('foldingCartonFinishingLine')) {
    /**
     * Folding carton finishings in quote order:
     * colors, coating, die/extra, then gluing.
     * Example: White, CMYK 4/0, Gloss Finish, Die Cutting, Straight Line Gluing, Auto Bottom
     */
    function foldingCartonFinishingLine($detail): string
    {
        $names = [];
        foreach (['first', 'glass', 'cut', 'bossing', 'extra_finishes', 'pasting'] as $key) {
            $value = $detail->{$key} ?? null;
            if (is_string($value)) {
                $decoded = json_decode($value, true);
                $value = is_array($decoded) ? $decoded : [];
            }
            if (!is_array($value)) {
                continue;
            }
            foreach ($value as $name) {
                $name = trim((string) $name);
                if ($name !== '' && strtolower($name) !== 'null') {
                    $names[] = $name;
                }
            }
        }

        return implode(', ', $names);
    }
}
if (!function_exists('getFinishesFromQueryDetail')) {

    function getFinishesFromQueryDetail($detail)
    {

        $var = NULL;
        if (is_array($detail->first)) {
            $first = $detail->first;
        } else {
            $first = json_decode($detail->first, true);
        }
        if (empty($first)) {
            $first = array($var);
        }
        if (is_array($detail->pasting)) {
            $pasting = $detail->pasting;
        } else {
            $pasting = json_decode($detail->pasting, true);
        }
        if (empty($pasting)) {
            $pasting = array($var);
        }
        if (is_array($detail->bossing)) {
            $bossing = $detail->bossing;
        } else {
            $bossing = json_decode($detail->bossing, true);
        }
        if (empty($bossing)) {
            $bossing = array($var);
        }
        if (is_array($detail->barrier_material)) {
            $barrier_material = $detail->barrier_material;
        } else {
            $barrier_material = json_decode($detail->barrier_material, true);
        }
        if (empty($barrier_material)) {
            $barrier_material = array($var);
        }
        if ($barrier_material[0] == "White") {
            $barrier_material = array("Barrier Material (white)");
        }
        if (is_array($detail->cut)) {
            $cut = $detail->cut;
        } else {
            $cut = json_decode($detail->cut, true);
        }
        if (empty($cut)) {
            $cut = array($var);
        }
        if ($detail->zipper) {
            $zipper = array($detail->zipper . ("(Zipper)"));
        } else {
            $zipper = array($detail->zipper);
        }
        if ($detail->tear_notch == 1) {
            $tear_notch = array("Tear Notch");
        } else {
            $tear_notch = array();
        }
        if ($detail->hanghole == 1) {
            $hang_hole = array("Hang Hole ($detail->hole)");
        } else {
            $hang_hole = array();
        }
        $a = array_merge($first, $pasting, $bossing, $cut, $zipper, $barrier_material, $tear_notch, $hang_hole);
        $a = array_filter($a);
        $a = array_values($a);
        $count1 = count($a);
        $finishes = "";
        foreach ($a as $keycheck => $check) {
            if ($keycheck == 0) {
                $finishes = $check;
            } else {
                $finishes = $finishes . " + " . $check;
            }
        }

        return $finishes;
    }
}
if (!function_exists('getDetailedFinishesForInv')) {

    function getDetailedFinishesForInv($detail)
    {
        $material = @$detail->material ? @$detail->material->product_name : null;
        $material = $material ? "Material: $material, " : "";
        $noOfSku = "No of Sku: " . $detail->no_of_qty . ", ";
        $dimensions = json_decode($detail->dimension);
        $dimensions = "Dimension: " . implode(" x ", $dimensions) . ", ";

        $first = $detail->first ? json_decode($detail->first) : [];
        $first = $first ?? [];
        $pasting = $detail->pasting ? json_decode($detail->pasting) : [];
        $pasting = $pasting ?? [];
        $glass = $detail->glass ? json_decode($detail->glass) : [];
        $glass = $glass ?? [];
        $bossing = $detail->bossing ? json_decode($detail->bossing) : [];
        $bossing = $bossing ?? [];
        $barrier_material = $detail->barrier_material ? json_decode($detail->barrier_material) : [];
        $barrier_material = $barrier_material ?? [];
        $extra_finishes = $detail->extra_finishes ? json_decode($detail->extra_finishes) : [];
        $extra_finishes = $extra_finishes ?? [];
        $cut = $detail->cut ? json_decode($detail->cut) : [];
        $cut = $cut ?? [];
        $zipper = $detail->zipper ? [$detail->zipper] : [];
        $tear_notch = $detail->tear_notch == 1 ? ["Tear Notch"] : [];
        $hang_hole = $detail->hanghole == 1 ? ["Hang Hole ($detail->hole)"] : [];
        $finishes = implode(" + ", array_filter(array_merge($first, $pasting, $bossing, $cut, $zipper, $barrier_material, $tear_notch, $glass, $extra_finishes, $hang_hole))) . ", ";

        $turnaround = @$detail->time ? "Turnaround Time: $detail->time" : "";

        return $material . $noOfSku . $dimensions . $finishes . $turnaround;
    }
}

if (!function_exists('getProcessObjectIdsByOrderId')) {
    function getProcessObjectIdsByOrderId($orderId): array
    {
        $order = UsCustomerOrder::with(['detail', 'inv_detail.query_detail'])->find($orderId);
        if (!$order || !$order->detail) {
            return [];
        }

        $categoryObjectId = DB::table('file_types')
            ->where('type', $order->detail->detail_type)
            ->value('production_flow_system_id');

        if (!$categoryObjectId) {
            return [];
        }

        $rfqDetail = optional($order->inv_detail)->MainRfqQueryDetail;
        $selectedFinishingIds = collect($rfqDetail->all_finishing ?? [])
            ->pluck('finishing_id')
            ->filter()
            ->values()
            ->all();

        $selectedFinishObjectIds = [];
        if (!empty($selectedFinishingIds)) {
            $selectedFinishObjectIds = DB::table('finishing_options')
                ->whereIn('id', $selectedFinishingIds)
                ->pluck('production_flow_system_id')
                ->filter()
                ->map(fn($id) => (string) $id)
                ->values()
                ->all();
        }

        $response = Http::get(productionFlowApiUrl('category-processes'), [
            'category_id' => $categoryObjectId,
        ]);

        if (!$response->successful()) {
            return [];
        }

        // dd($rfqDetail,$response->json('data'),$selectedFinishObjectIds);
        $processes = collect($response->json('data') ?? $response->json() ?? [])->values();
        if (empty($selectedFinishObjectIds)) {
            return $processes
                ->map(function ($process) {
                    $process = (array) $process;
                    $processId = $process['process_id'] ?? null;
                    if (is_array($processId)) {
                        return $processId['_id'] ?? $processId['id'] ?? null;
                    }
                    if (is_object($processId)) {
                        return $processId->_id ?? $processId->id ?? null;
                    }
                    return $process['_id'] ?? $process['id'] ?? $processId ?? null;
                })
                ->filter()
                ->map(fn($id) => (string) $id)
                ->unique()
                ->values()
                ->all();
        }

        $selectedFinishIdMap = array_fill_keys($selectedFinishObjectIds, true);

        $matchingProcesses = $processes->filter(function ($process) use ($selectedFinishIdMap) {
            $processArray = (array) $process;
            $candidateIds = collect();
            $rawIsFinishWise = $processArray['process_id']['is_finish_wise'] ?? true;
            if (is_string($rawIsFinishWise)) {
                $rawIsFinishWise = strtolower(trim($rawIsFinishWise));
            }
            $isFinishWise = !in_array($rawIsFinishWise, [false, 0, '0', 'false'], true);
            //            dd($isFinishWise,$processArray,$selectedFinishIdMap);

            // Non finish-wise processes should always be selected.
            if ($isFinishWise === false) {
                return true;
            }

            foreach (['finish_id', 'finishing_id', 'finish_ids', 'finishing_ids'] as $key) {
                if (!isset($processArray[$key])) {
                    continue;
                }
                $value = $processArray[$key];
                if (is_array($value)) {
                    $candidateIds = $candidateIds->merge($value);
                } else {
                    $candidateIds->push($value);
                }
            }

            foreach (['finishes', 'finish_options'] as $key) {
                if (!isset($processArray[$key]) || !is_array($processArray[$key])) {
                    continue;
                }
                foreach ($processArray[$key] as $finishItem) {
                    $finishItem = (array) $finishItem;
                    foreach (['_id', 'id', 'finish_id', 'finishing_id'] as $idKey) {
                        if (!empty($finishItem[$idKey])) {
                            $candidateIds->push($finishItem[$idKey]);
                        }
                    }
                }
            }

            foreach (['applicable_finishes', 'allowed_finishes'] as $key) {
                if (!isset($processArray[$key]) || !is_array($processArray[$key])) {
                    continue;
                }
                $candidateIds = $candidateIds->merge($processArray[$key]);
            }

            $candidateIds = $candidateIds
                ->filter()
                ->map(fn($id) => (string) $id)
                ->unique()
                ->values()
                ->all();

            foreach ($candidateIds as $candidateId) {
                if (isset($selectedFinishIdMap[$candidateId])) {
                    return true;
                }
            }
            return false;
        });

        return $matchingProcesses
            ->map(function ($process) {
                $process = (array) $process;
                $processId = $process['process_id'] ?? null;
                if (is_array($processId)) {
                    return $processId['_id'] ?? $processId['id'] ?? null;
                }
                if (is_object($processId)) {
                    return $processId->_id ?? $processId->id ?? null;
                }
                return $process['_id'] ?? $process['id'] ?? $processId ?? null;
            })
            ->filter()
            ->map(fn($id) => (string) $id)
            ->map(fn($id) => (string) $id)
            ->unique()
            ->values()
            ->all();
    }
}

if (!function_exists('productionFlowApiUrl')) {
    function productionFlowApiUrl(string $path = ''): string
    {
        $baseUrl = rtrim((string) config('services.production_flow.base_url'), '/');
        $path = ltrim($path, '/');
        return $path === '' ? $baseUrl : $baseUrl . '/' . $path;
    }
}

if (!function_exists('encodeInvoiceId')) {
    function encodeInvoiceId($invoiceId)
    {
        return base64_encode((($invoiceId * 19) - 452) * 39);
    }
}
if (!function_exists('sendFCMNotification')) {
    function sendFCMNotification($title, $body, $tokens, $data = [])
    {
        try {
            $notification = Notification::create($title, $body);

            $messages = [];
            foreach ($tokens as $token) {
                $messages[] = CloudMessage::withTarget('token', $token)
                    ->withNotification($notification)
                    ->withData($data);
            }

            $factory = (new Factory)
                ->withServiceAccount(storage_path('app/credentials/firebase.json'));
            $messaging = $factory->createMessaging();

            foreach ($messages as $message) {
                $messaging->send($message);
            }
            return $messaging;
        } catch (\Exception $e) {
            // ddWithUserId(43, $e->getMessage(), $tokens);
        }
    }
}

if (!function_exists('truncatedDimensions')) {
    function truncatedDimensions($dimensions)
    {
        if ($dimensions == null) {
        }
        return array_map(function ($dim) {
            $value = floor((float)$dim * 10) / 10;
            if (fmod($value, 1) == 0.0) {
                return intval($value);
            }
            return $value;
        }, $dimensions);
    }
}

if (!function_exists('queryDetailQtysMatch')) {
    function queryDetailQtysMatch($currentQueryId)
    {
        $current = UsCustomerOrderLatestDetails::find($currentQueryId);
        if (!$current) {
            return;
        }

        $qtyFound = [
            array_sum(json_decode($current->sku_qty1, true)),
            array_sum(json_decode($current->sku_qty2, true)),
            array_sum(json_decode($current->sku_qty3, true)),
        ];
        $details = DB::table('us_customer_order_latest_details')
            ->whereNotNull('final_unit_price1')
            ->where("id", "!=", $currentQueryId)
            ->where("image", $current->image)
            ->where("dimensions_1dp", $current->dimensions_1dp)
            ->select("id", "sku_qty1", "sku_qty2", "sku_qty3", "final_unit_price1", "image", "dimensions_1dp")
            ->get();

        $qtys = $details
            ->pluck('sku_qty1')
            ->merge($details->pluck('sku_qty2'))
            ->merge($details->pluck('sku_qty3'))
            ->filter(fn($qty) => !empty($qty))
            ->map(function ($qty) {
                $decoded = json_decode($qty, true);
                return is_array($decoded) ? array_sum($decoded) : 0;
            })
            ->values()
            ->toArray();



        foreach ($qtyFound as $key => $qty) {
            if (!in_array($qty, $qtys)) {
                unset($qtyFound[$key]);
            }
        }
        $same_qty_found = null;
        if ($qtyFound) {
            $same_qty_found = json_encode(array_values($qtyFound));
        }
        return $same_qty_found;
    }
}

if (!function_exists('getBase64ImagePath')) {
    function getBase64ImagePath($base64Image, $fileName, $dirctory = null)
    {
        //getting image name and extension from base64 string
        $base64Data = explode(';base64', $base64Image);
        $extension = explode("/", $base64Data[0])[1];
        // $lastDotPosition = strrpos($fileName, '.');
        // $fileName = $lastDotPosition !== false ? substr($fileName, 0, $lastDotPosition) : $fileName;
        $fileName = str_replace(' ', '_', $fileName);
        $fileName = time() . "_" . rand(100000, 999999) . "_" . $fileName . "." . $extension;


        $base64Image = preg_replace('/^data:image\/\w+;base64,/', '', $base64Image);
        $imageData = base64_decode($base64Image);

        $directory = $dirctory ? storage_path('app/public/' . $dirctory) : storage_path('app/public');
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $filePath = "$directory/$fileName";
        file_put_contents($filePath, $imageData);

        return "$dirctory/$fileName";
    }
}
if (!function_exists('unlinkDesignFromQueryDetail')) {
    function unlinkDesignFromQueryDetail($detailId)
    {
        $detail = UsCustomerOrderLatestDetails::find($detailId);
        $detail->design_id = null;
        $detail->save();
    }
}
if (!function_exists('maxInvIdForJson')) {
    function maxInvIdForJson()
    {
        return 2000000;

        if (auth()->user()->id == 54) {
            return 29000;
        }
        return 50000;
    }
}

if (!function_exists('updatePlans')) {
    function updatePlans($plans)
    {
        $planNames = array_keys($plans);
        $resultArray = array_map(function ($element) {
            return strpos($element, '_gang') !== false;
        }, $planNames);
        $updatedCalculation = [];
        if (in_array(true, $resultArray)) {
            foreach ($plans as $machineName => $calculation) {
                $updatedCalculation[$machineName] = $calculation;
                if (strpos($machineName, "_individual") !== false) {
                    $machineName = str_replace("_individual", "", $machineName);
                    $updatedCalculation[$machineName] = $calculation;
                }
            }
            $plans = $updatedCalculation;
        }
        return $plans;
    }
}
if (!function_exists('checkPlanType')) {
    function checkPlanType($name)
    {
        $gang = strpos($name, '_gang') !== false;
        return $gang ? "gang" : "individual";
    }
}
if (!function_exists('isMobileDevice')) {
    function isMobileDevice()
    {
        $userAgent = $_SERVER['HTTP_USER_AGENT'];

        $mobileDevices = [
            'Android',
            'iPhone',
            'iPad',
            'iPod',
            'webOS',
            'BlackBerry',
            'Windows Phone',
            'Opera Mini',
            'IEMobile',
            'Mobile'
        ];

        foreach ($mobileDevices as $device) {
            if (stripos($userAgent, $device) !== false) {
                return true;
            }
        }

        return false;
    }
}
if (!function_exists('compareFinishes')) {
    function compareFinishes($oldFinishes, $newFinishes)
    {
        $addedFinishes = array_values(array_diff($newFinishes, $oldFinishes));
        $removedFinishes = array_values(array_diff($oldFinishes, $newFinishes));

        return [
            'addedFinishes' => $addedFinishes,
            'removedFinishes' => $removedFinishes,
        ];
    }
}
if (!function_exists('timeDifferenceForLogs')) {
    function timeDifferenceForLogs($start_time, $end_time)
    {
        $end_time_format = date("m-d-Y H:i:s", strtotime($end_time));
        $start = new \DateTime($start_time);
        $end = new \DateTime($end_time);
        $interval = $start->diff($end);


        $parts = [];

        if ($interval->y > 0) {
            $parts[] = $interval->y . 'y';
        }
        if ($interval->m > 0) {
            $parts[] = $interval->m . 'M';
        }
        if ($interval->d > 0) {
            $parts[] = $interval->d . 'd';
        }
        if ($interval->h > 0) {
            $parts[] = $interval->h . 'h';
        }
        if ($interval->i > 0) {
            $parts[] = $interval->i . 'm';
        }
        if ($interval->s > 0 || empty($parts)) {
            $parts[] = $interval->s . 's';
        }

        return implode(' ', $parts) . " (" . $end_time_format . ")";
    }
}


if (!function_exists('queryApprovalCommentSelectColumns')) {
    function queryApprovalCommentSelectColumns(): array
    {
        return [
            'id',
            'module_id',
            'user_id',
            'action_by',
            'read_users',
            'comments',
            'approver_comments',
            'approver_user_id',
            'status_name',
            'status',
            'is_reprint_approval',
            'reprint_fault_group',
            'reprint_faults',
            'created_at',
            'updated_at',
        ];
    }
}

if (!function_exists('loadQueryRevisionComments')) {
    function loadQueryRevisionComments($queryId)
    {
        return DB::table('pending_approvals')
            ->where('module', 'query')
            ->where('module_id', $queryId)
            ->orderByDesc('id')
            ->get(queryApprovalCommentSelectColumns());
    }
}

if (!function_exists('reprintFaultGroupLabel')) {
    function reprintFaultGroupLabel($group): string
    {
        $map = [
            'sale_represent' => 'Sale Represent',
            'design' => 'DieLine / Designer',
            'logistics' => 'Production / Logistics / Shipping',
        ];

        return $map[(string) $group] ?? (string) ($group ?: 'Reprint');
    }
}

if (!function_exists('cleanReprintRequestComment')) {
    function cleanReprintRequestComment(?string $raw): string
    {
        $text = trim((string) $raw);
        if ($text === '') {
            return '';
        }

        // Strip auto-generated "Reprint faults: X, Y" prefix from stored request comments.
        $text = preg_replace('/^Reprint faults:\s*[^\r\n]*\s*/i', '', $text);
        $text = trim((string) $text);

        return $text;
    }
}

if (!function_exists('formatQueryApprovalDisplayEntries')) {
    /**
     * Build display entries for query pending_approvals (incl. reprint approver comments).
     *
     * @param  iterable  $revisionComments
     * @return array<int, array<string, mixed>>
     */
    function formatQueryApprovalDisplayEntries($revisionComments): array
    {
        if (!is_array($revisionComments) && !is_object($revisionComments)) {
            return [];
        }

        $items = [];
        foreach ($revisionComments as $comment) {
            $items[] = $comment;
        }
        if (!$items) {
            return [];
        }

        $userIds = [];
        foreach ($items as $comment) {
            foreach (['user_id', 'action_by', 'approver_user_id'] as $field) {
                $uid = (int) ($comment->{$field} ?? 0);
                if ($uid > 0) {
                    $userIds[] = $uid;
                }
            }
        }

        $userNames = [];
        foreach ($items as $comment) {
            if (!empty($comment->user) && !empty($comment->user->name)) {
                $userNames[(int) $comment->user_id] = $comment->user->name;
            }
            if (!empty($comment->actionBy) && !empty($comment->actionBy->name)) {
                $userNames[(int) $comment->action_by] = $comment->actionBy->name;
            }
        }
        $missing = array_values(array_diff(array_unique($userIds), array_keys($userNames)));
        if ($missing) {
            $userNames += \App\Models\User::whereIn('id', $missing)->pluck('name', 'id')->toArray();
        }

        $entries = [];
        foreach ($items as $comment) {
            $isReprint = (int) ($comment->is_reprint_approval ?? 0) === 1
                || (string) ($comment->status_name ?? '') === 'Reprint Approval';
            $requestText = cleanReprintRequestComment($comment->comments ?? '');
            $approverText = trim((string) ($comment->approver_comments ?? ''));
            $status = (int) ($comment->status ?? 0);
            $requesterId = (int) ($comment->user_id ?? 0);
            $approverId = (int) ($comment->action_by ?? ($comment->approver_user_id ?? 0));

            if ($isReprint) {
                $faultLabel = reprintFaultGroupLabel($comment->reprint_fault_group ?? '');
                $faults = [];
                if (!empty($comment->reprint_faults)) {
                    $decoded = is_array($comment->reprint_faults)
                        ? $comment->reprint_faults
                        : (json_decode((string) $comment->reprint_faults, true) ?: []);
                    if (is_array($decoded)) {
                        $faults = array_values(array_filter(array_map('strval', $decoded)));
                    }
                }

                if ($approverText !== '') {
                    $plain = $approverText;
                    if ($faults) {
                        $plain .= ' (' . implode(', ', $faults) . ')';
                    }
                    $entries[] = [
                        'time' => (string) ($comment->updated_at ?: $comment->created_at),
                        'title' => 'Reprint approval',
                        'subtitle' => $faultLabel,
                        'faults' => $faults,
                        'request' => $requestText,
                        'approval' => $approverText,
                        'text' => $plain,
                        'user' => $approverId ? ($userNames[$approverId] ?? null) : null,
                        'type' => 'reprint_approval',
                        'badge' => $status === 2 ? 'Approved' : ($status === 1 ? 'Rejected' : 'Pending'),
                    ];
                    continue;
                }

                if ($requestText === '' && empty($faults)) {
                    continue;
                }

                $entries[] = [
                    'time' => (string) $comment->created_at,
                    'title' => 'Reprint request',
                    'subtitle' => $faultLabel,
                    'faults' => $faults,
                    'request' => $requestText,
                    'approval' => '',
                    'text' => $requestText !== '' ? $requestText : ('Faults: ' . implode(', ', $faults)),
                    'user' => $requesterId ? ($userNames[$requesterId] ?? null) : null,
                    'type' => 'reprint_request',
                    'badge' => $status === 0 ? 'Pending' : null,
                ];
                continue;
            }

            $rawRequest = trim((string) ($comment->comments ?? ''));
            if ($rawRequest === '') {
                continue;
            }

            $prefix = trim((string) ($comment->status_name ?? ''));
            $entries[] = [
                'time' => (string) $comment->created_at,
                'title' => $prefix !== '' ? $prefix : 'Comment',
                'subtitle' => '',
                'faults' => [],
                'request' => $rawRequest,
                'approval' => '',
                'text' => $rawRequest,
                'user' => $requesterId ? ($userNames[$requesterId] ?? null) : null,
                'type' => 'revision',
                'badge' => null,
            ];
        }

        usort($entries, function ($a, $b) {
            return strtotime($b['time'] ?: '1970-01-01') <=> strtotime($a['time'] ?: '1970-01-01');
        });

        return $entries;
    }
}

if (!function_exists('getComments')) {
    function getComments($revision_comments)
    {
        $comments = [];
        $authUserId = Auth::id();
        if (!$authUserId) {
            return $comments;
        }
        if (!is_array($revision_comments) && !is_object($revision_comments)) {
            return $comments;
        }

        $items = [];
        foreach ($revision_comments as $comment) {
            $items[] = $comment;
        }
        if (!$items) {
            return $comments;
        }

        // Map source rows for read-state (by id when available).
        $readById = [];
        foreach ($items as $comment) {
            $id = (int) ($comment->id ?? 0);
            if ($id < 1) {
                continue;
            }
            $read = ((int) ($comment->user_id ?? 0) === (int) $authUserId);
            if (!$read) {
                $read = in_array($authUserId, json_decode($comment->read_users ?? '[]', true) ?? [], false);
            }
            $readById[$id] = $read;
        }

        foreach (formatQueryApprovalDisplayEntries($items) as $index => $entry) {
            $source = $items[$index] ?? null;
            // Prefer matching by closest source row with same created/updated stamp.
            $read = true;
            foreach ($items as $comment) {
                $isReprint = (int) ($comment->is_reprint_approval ?? 0) === 1
                    || (string) ($comment->status_name ?? '') === 'Reprint Approval';
                $stamp = (string) (($isReprint && trim((string) ($comment->approver_comments ?? '')) !== '')
                    ? ($comment->updated_at ?: $comment->created_at)
                    : $comment->created_at);
                if ($stamp === (string) $entry['time'] || strtotime($stamp) === strtotime((string) $entry['time'])) {
                    $cid = (int) ($comment->id ?? 0);
                    $read = $cid && array_key_exists($cid, $readById) ? $readById[$cid] : false;
                    break;
                }
            }

            $comments[] = [
                'text' => $entry['text'] ?? '',
                'date' => $entry['time'],
                'read' => $read,
                'user' => $entry['user'] ?? null,
                'type' => $entry['type'] ?? 'revision',
                'badge' => $entry['badge'] ?? null,
                'title' => $entry['title'] ?? null,
                'subtitle' => $entry['subtitle'] ?? null,
                'faults' => $entry['faults'] ?? [],
                'request' => $entry['request'] ?? '',
                'approval' => $entry['approval'] ?? '',
            ];
        }

        return $comments;
    }
}
if (!function_exists('firstLettersOfString')) {
    function firstLettersOfString($string, $optional = false)
    {

        if ($string && strlen($string)) {
            $words = explode(" ", $string);
            $first = substr($words[0], 0, 1);
            $second = array_key_exists(1, $words) ? substr($words[1], 0, 1) : "";
            if ($optional) {
                dd($string, $words);
            }
            return strtoupper($first . $second);
        }
        return "";
    }
}
if (!function_exists('stringToColor')) {
    function stringToColor($str)
    {
        $hash = 0;
        for ($i = 0; $i < strlen($str); $i++) {
            $hash = ord($str[$i]) + (($hash << 5) - $hash);
        }
        $hue = $hash % 360;
        return "hsl(" . $hue . ", 70%, 50%)";
    }
}

if (!function_exists('getCadParentId')) {
    function getCadParentId($query_id)
    {
        $pdf_ids = DB::table("us_customer_order_latest_details")->where("us_customer_order_id", $query_id)->whereNotNull("pdf_id")->pluck("pdf_id")->toArray();
        $pdf = DB::table("pdfs")->whereIn("id", $pdf_ids)->whereNotNull("p_id")->first();
        $parentId = $pdf ? $pdf->p_id : null;
        if (!$parentId) {
            $query = DB::table("us_customer_order_latests")->where("id", $query_id)->first("customer_id");
            $cadParent = new CadParent();
            $cadParent->customer_id = $query->customer_id;
            $cadParent->save();
            $parentId = $cadParent->id;
        }
        return $parentId;
    }
}
if (!function_exists('updateKeysForTiers')) {
    function updateKeysForTiers($arr, $optional = null)
    {
        $newArr = [1 => 0, 2 => 0, 3 => 0];
        if ($arr) {
            for ($i = 0; $i < 3; $i++) {
                $element = $arr[$i];
                if (!is_array($element)) {
                    $element = round($element, 3);
                }
                $newArr[$i + 1] = $element;
            }
        }
        return $newArr;
    }
}
if (!function_exists('iconNameAndColorOfString')) {
    function iconNameAndColorOfString($string, $color = null, $optional = false)
    {
        $name = firstLettersOfString($string, $optional);
        if (!$color) {
            $color = stringToColor($name);
        }
        $complete_name = $string;
        return compact("name", "color", "complete_name");
    }
}
if (!function_exists('RefreshQueryListing')) {
    function RefreshQueryListing($query, $oldStatus = null)
    {
        sendExhibitionQuoteStatusNotification($query, $oldStatus);

        if (isDomainLive()) {
            $data = [
                "old_status" => $oldStatus,
                "query_id" => $query->id,
                "new_status" => (int)$query->status_order
            ];

            //            if (Auth::user()->id == 43) {
            //                $time1 = microtime(true);
            //                \Log::info("before $time1");
            //            }

            $ch = curl_init("https://zoho-chat-node-t3qv.vercel.app/api/update-query-status");
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($data),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => false,   // response ignore
                CURLOPT_TIMEOUT_MS => 80,           // max total wait
                CURLOPT_CONNECTTIMEOUT_MS => 40,    // sirf connect try
                CURLOPT_NOSIGNAL => true,
            ]);
            curl_exec($ch);
            curl_close($ch);


            //            if (Auth::user()->id == 43) {
            //                $time2 = microtime(true);
            //                \Log::info("after $time2");
            //                \Log::info("diff " . (($time2 - $time1) * 1000));
            //            }

        }

        $updates = [];
        if ($query->status_order == 2) {

            if ($oldStatus == 4 || $oldStatus == 5) {
                $statusName = "revision";
            }

            if ($oldStatus < 2) {
                $statusName = $query->quote_by == null ? "new" : "updated";
            }

            if (@$statusName) {
                $updates['status_name'] = $statusName;
            }
            $firstType = @$query->order_Detail->first()->type;
            if ($firstType > 4) {
                $responseTags = sendQueryToThirdParty($query);
                if ($responseTags['status'] == 'success' && @$responseTags['tags']) {
                    $updates['tag_names'] = $responseTags['tags'];
                }
            }
        }

        if (@$updates) {
            DB::table('us_customer_order_latests')->where('id', $query->id)->update($updates);
        }


        if ($query->status_order == 2) {
            $layouts = XmlLayout::where("query_id", $query->id)->where("image", "like", "%_individual%");
            foreach ($query->order_Detail as $detail) {
                if ($detail->type == 1 && $detail->process_auto == 1 && $detail->area_required == 1) {
                    $orderNo = $detail->order_no;
                    $layout = (clone $layouts)->whereHas("placedObjects", function ($q) use ($orderNo) {
                        $q->where("order_no", $orderNo);
                    })->first();
                    if (!$layout) {
                        continue;
                    }
                    $area = $layout->calculate_area_per_station;
                    $detail->area = $area;
                    $detail->area_required = 0;
                    $detail->save();
                    // Update the PDF area only when no other query uses this PDF.
                    if ($detail->pdf_id) {
                        $otherQueryCount = UsCustomerOrderLatestDetails::where('us_customer_order_id', '!=', $query->id)
                            ->where('pdf_id', $detail->pdf_id)
                            ->count();
                        if ($otherQueryCount == 0) {
                            $pdf = \App\Pdf::find($detail->pdf_id);
                            if ($pdf) {
                                $pdf->area = $area;
                                $pdf->save();
                            }
                        }
                    }
                }
            }
        }

        if ($query->status_order == 4) {
            foreach ($query->order_Detail as $singledetail) {
                $chat = new QueryChat();
                $chat->query_id = $query->id;
                $chat->detail_id = $singledetail->id;
                $chat->text = 'Quote Created';
                $chat->type = 'status';
                $chat->senderId = auth()->user()->id;
                $chat->save();

                //                    $mainurl = "https://erp.print247.us/quote?ref_no={$query->order_ref}&detailid={$singledetail->id}";
                //                    $url = "https://erp.print247.us/quote/?url=" . urlencode($mainurl);
                //
                //                    $ch = curl_init();
                //                    curl_setopt_array($ch, [
                //                        CURLOPT_URL => $url,
                //                        CURLOPT_RETURNTRANSFER => true,
                //                        CURLOPT_TIMEOUT_MS => 100, // 0.1 second
                //                        CURLOPT_SSL_VERIFYHOST => false,
                //                        CURLOPT_SSL_VERIFYPEER => false,
                //                        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; QuickFetcher/1.0)',
                //                    ]);
                //                    curl_exec($ch);
                //                    curl_close($ch);
            }
        }
    }
}

if (!function_exists('sendExhibitionQuoteStatusNotification')) {
    /**
     * Queue an outbound exhibition-quote status webhook without delaying the save request.
     */
    function sendExhibitionQuoteStatusNotification($query, $oldStatus = null): bool
    {
        if (!$query || empty($query->id)) {
            return false;
        }

        $newStatus = (int) $query->status_order;
        $previousStatus = $oldStatus === null ? null : (int) $oldStatus;
        if ($previousStatus !== null && $previousStatus === $newStatus) {
            return false;
        }

        $isExhibitionQuote = (int) $query->quick_quote;
        if (!$isExhibitionQuote || !config('services.quote_notifications.enabled')) {
            return false;
        }

        $changedBy = Auth::user() ? [
            'id' => Auth::user()->id,
            'name' => Auth::user()->name,
            'email' => Auth::user()->email,
        ] : null;

        $occurredAt = now();
        // Same timestamp-based shape as `evt_ZZTEST-${Date.now()}` in the
        // receiver's test script. ERP + quote ID identify live events and
        // prevent collisions when different quotes change in the same ms.
        $eventId = sprintf(
            'evt_ERP-%s-%d',
            $occurredAt->format('Uv'),
            (int) $query->id
        );

        PrepareExhibitionQuoteStatusWebhook::dispatch(
            (int) $query->id,
            $previousStatus,
            $newStatus,
            $eventId,
            $occurredAt->toIso8601String(),
            $changedBy
        )->afterCommit()->afterResponse();

        return true;
    }
}

if (!function_exists('sendNotification')) {
    function sendNotification($notification)
    {
        $user_ids = json_decode($notification->unread_users);
        $tokens = getFCMTokensFromUserIds($user_ids);
        sendFCMNotification($notification->title, $notification->body, $tokens, ["notifyUser" => "yes", "icon" => $notification->image]);
    }
}
if (!function_exists('userLoggedIn')) {
    function userLoggedIn()
    {
        $user = Auth::user();
        $ip = request()->ip() ?: ($_SERVER['REMOTE_ADDR'] ?? null);
        // Bind session to login IP so middleware can force re-login if it changes.
        if ($user && $ip) {
            session([
                'login_ip' => $ip,
                'erp_login_at' => time(),
            ]);
            // Fresh login clears force-relogin flag for this user.
            if (function_exists('cache')) {
                \Illuminate\Support\Facades\Cache::forget('erp_force_relogin_user:' . $user->id);
            }
        }
        //        dd($ip,whiteListIPs());
        if (isDomainLive() && $user && !in_array($ip, whiteListIPs())) {
            $device = getDeviceInfo();
            $name = $user->name;
            $email = $user->email;
            $ipLink = "https://whatismyipaddress.com/ip/" . $ip;
            $message = "--------------------\n";
            $message .= "ðŸ” *User Login Detected*\n\nðŸ‘¤ *Name:* $name\nðŸ“§ *Email:* $email\nðŸ’» *Device:* $device\nðŸŒ *IP Address:* [$ip](" . $ipLink . ")";
            $channelId = "O5692462000001524039";
            $optionalParam = compact("ip");
            zohoCliqSendTextMessageInChannel($channelId, $message, $optionalParam);
        }
    }
}
if (!function_exists('whiteListIPs')) {
    function whiteListIPs()
    {
        $dbIps = \App\ImpUrl::whereNotNull('name')
            ->pluck('name')
            ->map(function ($url) {
                // http:// ya https:// remove
                return preg_replace('#^https?://#', '', trim($url));
            })
            ->toArray();

        // Static allowlist
        $staticIps = [
            "116.58.20.234",
            "116.58.10.226",
            "103.207.87.243",
            "116.58.20.235",
        ];

        // Merge + unique
        $allowedIps = array_values(array_unique(array_merge($staticIps, $dbIps)));
        return $allowedIps;
    }
}

if (!function_exists('isExemptFromLocationRules')) {
    /**
     * Skip mandatory location checks ONLY when users.login_without_location = 1
     * (managed in Active Login Sessions → Login Without Location).
     * Admin role alone does NOT skip location.
     */
    function isExemptFromLocationRules($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return false;
        }

        // Fresh DB read so toggles apply on the next request.
        try {
            $flag = \Illuminate\Support\Facades\DB::table('users')
                ->where('id', $user->id)
                ->value('login_without_location');

            return (int) $flag === 1;
        } catch (\Throwable $e) {
            // fall through
        }

        if (method_exists($user, 'canLoginWithoutLocation')) {
            return $user->canLoginWithoutLocation();
        }

        return (int) ($user->login_without_location ?? 0) === 1;
    }
}

if (!function_exists('requiredLocationAccuracyMeters')) {
    /** Required GPS accuracy in meters (max allowed). */
    function requiredLocationAccuracyMeters(): float
    {
        return 10.0;
    }
}

if (!function_exists('isExactGpsAccuracy')) {
    /**
     * True when browser-reported accuracy is within required meters (default 10m).
     */
    function isExactGpsAccuracy($accuracy): bool
    {
        if ($accuracy === null || $accuracy === '') {
            return false;
        }
        if (!is_numeric($accuracy)) {
            return false;
        }

        return (float) $accuracy <= requiredLocationAccuracyMeters();
    }
}

if (!function_exists('getFCMTokensFromUserIds')) {
    function getFCMTokensFromUserIds($user_ids = [])
    {

        // Step 1: Get latest active session per user
        $latestSessions = \App\Session::whereIn('user_id', $user_ids)
            ->where('active', 1)
            ->orderByDesc('created_at')
            ->get()
            ->unique('user_id')
            ->values(); // returns Collection of Session models
        $sessionIds = $latestSessions->pluck('id')->toArray();


        $fcmTokens = \App\UserSessionFcmToken::whereIn('session_id', $sessionIds)
            ->orderBy('created_at', 'desc')
            ->get()
            ->unique('session_id') // One latest token per session
            ->pluck('fcm_token')
            ->toArray();

        return $fcmTokens;
    }
}
if (!function_exists('userSessionFcmToken')) {
    function userSessionFcmToken()
    {
        $token = \App\UserSessionFcmToken::where("user_id", auth()->id())->where("session_id", session()->getId())->first("fcm_token");
        return $token ? $token->fcm_token : "";
    }
}
if (!function_exists('getNotificationsOfUser')) {
    function getNotificationsOfUser()
    {
        $user_id = Auth::user()->id;
        return DB::table("notifications")
            ->where("read_users", "like", "%$user_id%")
            ->orWhere("unread_users", "like", "%$user_id%")
            ->orderBy("created_at", "desc")->limit(50)->get();
    }
}
if (!function_exists('getDateForNotification')) {
    function getDateForNotification($date)
    {
        $time = strtotime($date);
        $today = date("Y-m-d");
        $yesterday = date("Y-m-d", strtotime("-1 day"));
        $date = date("Y-m-d", $time);
        if ($date == $today) {
            return date("h:i a", $time);
        } else if ($date == $yesterday) {
            return "Yesterday";
        } else {
            return date("M d", $time);
        }
    }
}
if (!function_exists('checkIfAreaIsUnderSpecificPercentage')) {
    function checkIfAreaIsUnderSpecificPercentage($area, $snapArea)
    {
        return $area >= $snapArea * 0.95 && $area <= $snapArea * 1.05;
    }
}
if (!function_exists('getQueryStatusChangeMessage')) {
    function getQueryStatusChangeMessage($query)
    {
        $newStatus = $query->status_order;
        if ($newStatus == 4) {
            $message = "Quote created.";
        } else if ($newStatus == 5) {
            $invoice = $query->estimate_invoices->first()->inv_ref;
            $message = "Estimate Created ($invoice).";
        } else if ($newStatus == 6) {
            $message = "Query Cancelled.";
        } else {
            $audit = Audit::where("auditable_type", "App\Models\UsCustomerOrderLastest")
                ->where("auditable_id", $query->id)
                ->where("new_values", "like", "%status_order%")
                ->orderBy("id", "desc")->first();
            $previousStatus = json_decode($audit->old_values)->status_order;
            $newStatus = $query->status_order;
            $reverse = $previousStatus > $newStatus;
            $text = $reverse ? "reverse" : "send";
            $statusesData = ["Created", "Pending Dieline", "Pending Supervisor", "Pending Supervisor"];
            $statusesData[-3] = "Soft Edit";
            $newStatusText = $statusesData[$newStatus];
            $message = "Query is $text to $newStatusText";
        }
        return $message;
    }
}

if (!function_exists('getLatLongOfUSAStates')) {
    function getLatLongOfUSAStates()
    {

        return [
            "AL" => ["latitude" => 32.83472, "longitude" => -86.63333],
            "AK" => ["latitude" => 64.73167, "longitude" => -152.47000],
            "AZ" => ["latitude" => 34.56667, "longitude" => -111.85611],
            "AR" => ["latitude" => 34.6358, "longitude" => -92.4783],
            "CA" => ["latitude" => 37.16611, "longitude" => -119.44944],
            "CO" => ["latitude" => 39.00000, "longitude" => -105.545167],
            "CT" => ["latitude" => 41.5357, "longitude" => -72.6636],
            "DE" => ["latitude" => 38.98000, "longitude" => -75.51167],
            "FL" => ["latitude" => 28.68139, "longitude" => -82.46000],
            "GA" => ["latitude" => 32.662111, "longitude" => -83.438306],
            "HI" => ["latitude" => 20.1384, "longitude" => -155.6653],
            "ID" => ["latitude" => 44.0154, "longitude" => -114.7514],
            "IL" => ["latitude" => 40.0000, "longitude" => -89.0000],
            "IN" => ["latitude" => 39.7837, "longitude" => -86.6023],
            "IA" => ["latitude" => 41.6000, "longitude" => -93.5000],
            "KS" => ["latitude" => 38.5000, "longitude" => -98.0000],
            "KY" => ["latitude" => 37.5000, "longitude" => -85.5000],
            "LA" => ["latitude" => 30.8000, "longitude" => -91.5000],
            "ME" => ["latitude" => 45.0000, "longitude" => -69.0000],
            "MD" => ["latitude" => 39.0000, "longitude" => -76.0000],
            "MA" => ["latitude" => 42.0000, "longitude" => -71.0000],
            "MI" => ["latitude" => 45.0000, "longitude" => -84.0000],
            "MN" => ["latitude" => 46.0000, "longitude" => -93.0000],
            "MS" => ["latitude" => 32.5000, "longitude" => -89.0000],
            "MO" => ["latitude" => 38.0000, "longitude" => -92.5000],
            "MT" => ["latitude" => 47.0000, "longitude" => -109.0000],
            "NE" => ["latitude" => 41.5000, "longitude" => -99.0000],
            "NV" => ["latitude" => 39.0000, "longitude" => -116.0000],
            "NH" => ["latitude" => 43.0000, "longitude" => -71.5000],
            "NJ" => ["latitude" => 40.0000, "longitude" => -74.5000],
            "NM" => ["latitude" => 34.0000, "longitude" => -106.0000],
            "NY" => ["latitude" => 42.9636, "longitude" => -75.8710],
            "NC" => ["latitude" => 35.0000, "longitude" => -79.0000],
            "ND" => ["latitude" => 47.0000, "longitude" => -100.0000],
            "OH" => ["latitude" => 40.0000, "longitude" => -82.5000],
            "OK" => ["latitude" => 35.0000, "longitude" => -97.0000],
            "OR" => ["latitude" => 43.0000, "longitude" => -120.0000],
            "PA" => ["latitude" => 40.5000, "longitude" => -77.0000],
            "RI" => ["latitude" => 41.5000, "longitude" => -71.5000],
            "SC" => ["latitude" => 33.0000, "longitude" => -80.0000],
            "SD" => ["latitude" => 44.0000, "longitude" => -100.0000],
            "TN" => ["latitude" => 35.0000, "longitude" => -86.0000],
            "TX" => ["latitude" => 31.0000, "longitude" => -100.0000],
            "UT" => ["latitude" => 39.0000, "longitude" => -111.0000],
            "VT" => ["latitude" => 44.0000, "longitude" => -72.5000],
            "VA" => ["latitude" => 37.5000, "longitude" => -79.0000],
            "WA" => ["latitude" => 47.400902, "longitude" => -121.490494],
            "WV" => ["latitude" => 38.491226, "longitude" => -80.954456],
            "WI" => ["latitude" => 44.268543, "longitude" => -89.616508],
            "WY" => ["latitude" => 42.755966, "longitude" => -107.30249],
        ];
    }
}


if (!function_exists('getStatesActiveDates')) {
    function getStatesActiveDates()
    {
        $states = State::pluck("code", "name")->toArray();
        $allOrders = UsCustomerOrder::with("shipment_address", "inv_detail")
            ->whereHas("shipment_address")
            ->whereHas("inv_detail")
            ->where("new_status", 3)->orderBy("created_at")
            ->get()->groupBy("shipment_address.state");
        $data = [];
        foreach ($allOrders as $state => $orders) {
            $state = strlen($state) == 2 ? $state : (array_key_exists($state, $states) ? $states[$state] : null);
            if (!empty($state)) {
                $data[$state] = $orders->first()->created_at->format("Y-m-d");
            }
        }
        return $data;
    }
}
if (!function_exists('notPriceDependentFinishesForMylar')) {
    function notPriceDependentFinishesForMylar()
    {
        return [
            15, //valve (instead of valve we have front,back,one way and two way)
            14, //window
            17, //Bottom Open (Zip Side Sealed)
            334, //Bottom Open
            18, //Open Zipper
            19, //Rounded Corner
            20, //Sharp Corner
            181, //Nfc embeded
            226, //Same as Previous
            234, //Fin Sealed
            296, //Running Meter per Roll
            // 80,//Standard Zipper
            // 81,// CR Zipper
            321, //Press to close standard
            322, //Press to close standard
            85, //Tear Notch Yes
            90, //Tear Notch No
            86, //hang hole yes
            87, //hanghole no
            91, //euro
            92, //round
        ];
    }
}

if (!function_exists('getDimensionFullName')) {
    function getDimensionFullName($dim)
    {
        $dim = strtolower(trim((string) $dim));
        $names = [
            'w' => 'width',
            'width' => 'width',
            'h' => 'height',
            'height' => 'height',
            'l' => 'length',
            'length' => 'length',
            'g' => 'gusset',
            'gusset' => 'gusset',
            'guzzet' => 'gusset',
            'd' => 'diameter',
            'dia' => 'diameter',
            'diameter' => 'diameter',
        ];

        return $names[$dim] ?? '';
    }
}

if (!function_exists('dimensionNamesForProductType')) {
    function dimensionNamesForProductType($productType)
    {
        return DB::table('us_customer_order_img as u')
            ->join(DB::raw("
        JSON_TABLE(
            u.dimension_name,
            '$[*]' COLUMNS (
                dimension VARCHAR(255) PATH '$'
            )
        ) as jt
    "), DB::raw('1'), '=', DB::raw('1'))
            ->where('u.status', 1)
            ->where('u.type', $productType)
            ->selectRaw('LOWER(TRIM(jt.dimension)) as dimension')
            ->distinct()
            ->pluck('dimension')
            ->map(function ($item) {
                return getDimensionFullName($item);
            })
            ->toArray();
    }
}

if (!function_exists('rollProductIds')) {
    function rollProductIds()
    {
        return [
            51, // Film Roll
            // 55, //Pillow Pouch
        ];
    }
}

if (!function_exists('dielineSuperVisorEmails')) {
    function dielineSuperVisorEmails()
    {
        return ['moelan.design@print247.us'];
    }
}
if (!function_exists('dielineSuperVisorIds')) {
    function dielineSuperVisorIds()
    {
        $emails = dielineSuperVisorEmails();
        return DB::table('users')->whereIn('email', $emails)->where('is_active', 1)->pluck('id')->toArray();
    }
}

if (!function_exists('queryPlansReadyForPendingManager')) {
    /**
     * Pending Manager waits until every plan is complete.
     * Status 3 is not required and counts as done, except the ColorWing combined
     * plan (processing type 290), which starts there while its project plans run.
     * Failed and in-process plans hold the query.
     */
    function queryPlansReadyForPendingManager(int $queryId): bool
    {
        $plans = ProjectCalculation::where('query_id', $queryId)->get(['status', 'processing_type']);
        if ($plans->isEmpty()) {
            return false;
        }

        $hasComplete = false;
        foreach ($plans as $plan) {
            $status = (int) $plan->status;
            if ($status === 5) {
                $hasComplete = true;
                continue;
            }
            if ($status === 3 && (int) $plan->processing_type !== 290) {
                continue;
            }

            return false;
        }

        return $hasComplete;
    }
}

if (!function_exists('weight_calculate_single_detail')) {
    function weight_calculate_single_detail($dt)
    {
        if ($dt) {

            $wps = [0, 0, 0];
            $weightformailer = $weight = $vol_weight = 0;
            $qty = [
                array_sum(json_decode($dt->sku_qty1)),
                array_sum(json_decode($dt->sku_qty2)),
                array_sum(json_decode($dt->sku_qty3))
            ];


            if (@$dt->material && $dt->area) {
                $area = (float)$dt->area / 10000;
                $gram = @$dt->material->gram;
                if ($dt->type == 1) {
                    $gram = $gram + ($gram * 0.00);
                    $weight = $area * ($gram) * 1.13;
                    $wps = calculateWps($weight, $qty);
                    $main_dimension = json_decode($dt->dimension);
                    if (count($main_dimension) == 3) {
                        $vol_weight = ((((($main_dimension[0] * 25.4) / 10) * (($main_dimension[1] * 25.4) / 10) * (($main_dimension[2] * 25.4) / 10)) / 5000) * 1.10) * 1000;
                    } else {
                        $vol_weight = (((($dt->lenght / 10) * ($dt->width / 10) * ($dt->height / 10)) / 5000) * 1.10) * 1000;
                    }
                }
                if ($dt->type == 2) {

                    $gram = (int)$dt->thickness_micro;

                    $gramage = $gram + ($gram * 0.125);
                    $weight = $area * $gramage;
                    $weight = $weight * 1.13;

                    $wps = calculateWps($weight, $qty);
                    $vol_weight = (((($dt->lenght / 10) * ($dt->width / 10) * ($dt->height / 10)) / 5000) * 1.10) * 1000;
                }
                if ($dt->type == 3) {
                    $gramage = $gram + ($gram * 0.00);

                    if ($dt->image == 232) {
                        $noOfLayers = null;
                        $finishings = $dt->all_finishing;
                        if (is_array($finishings)) {
                            $layersFinishFound = array_filter($finishings, function ($finish) {
                                return $finish->finishing_id == 287;
                            });
                            $noOfLayers = count($layersFinishFound) ? reset($layersFinishFound)->value : null;
                        } else {
                            $check = $dt->all_finishing->where('finishing_id', 287)->first();
                            $noOfLayers = $check ? $check->value : null;
                        }
                        if ($noOfLayers && is_numeric($noOfLayers)) {
                            $no_of_layers = intval($noOfLayers);
                            $weight = $area * $gramage * 1.13 * $no_of_layers;
                        } else {
                            dd('Please Add No of Layers Finish');
                        }
                    } else {
                        $weight = $area * $gramage * 1.13;
                    }


                    $wps = calculateWps($weight, $qty);
                    $vol_weight = (((($dt->lenght / 10) * ($dt->width / 10) * ($dt->height / 10)) / 5000) * 1.10) * 1000;
                }
                if ($dt->type == 4) {
                    $vol_weight = (((($dt->lenght / 10) * ($dt->width / 10) * ($dt->height / 10)) / 5000) * 1.10) * 1000;
                    $gramage = $gram + ($gram * 0.00);
                    $weight = $area * $gramage;
                    $weightformailer = $area * ($gramage + 150);
                    $new_weight = max($weight, $vol_weight);
                    $weight = $weight * 1.13;

                    $new_weight = $new_weight * 1.13;
                    if ($dt->image == 156) {
                        $wps = calculateWps($weightformailer, $qty);
                        $vol_weight = $weightformailer;
                    } else {
                        $wps = calculateWps($new_weight, $qty);
                    }
                }
                if ($dt->type > 4) {
                    $gramage = $gram + ($gram * 0.00);
                    $dimension = json_decode($dt->dimension);
                    $l = @$dimension[0] * 25.4 ?? 0;
                    $w = @$dimension[1] * 25.4 ?? 0;
                    $h = @$dimension[2] * 25.4 ?? 0;
                    if ($l != 0 && $w != 0 && $h != 0) {
                        $vol_weight = (((($l / 10) * ($w / 10) * ($h / 10)) / 5000) * 1.10) * 1000;
                    } else {
                    }

                    //                    ddWithUserId([54],$vol_weight,$dimension,$dt);
                    if ((int)$area === 0) {
                        $weight = (float)@$dt->weight_calculate_other;
                    } else {
                        $weight = $area * $gramage * 1.13;
                    }
                    $wps = calculateWps($weight, $qty);
                }
            } else {
                if ($dt->type > 4) {

                    $dimension = json_decode($dt->dimension);
                    $l = @$dimension[0] * 25.4 ?? 0;
                    $w = @$dimension[1] * 25.4 ?? 0;
                    $h = @$dimension[2] * 25.4 ?? 0;
                    if ($l != 0 && $w != 0 && $h != 0) {
                        $vol_weight = (((($l / 10) * ($w / 10) * ($h / 10)) / 5000) * 1.10) * 1000;
                    } else {
                        if (stripos(@$dt->usOrderdelImg->dimension_name, 'D') !== false) {
                            $dimension = json_decode($dt->dimension);
                            $l = @$dimension[0] * 25.4 ?? 0;
                            $w = @$dimension[1] * 25.4 ?? 0;
                            $h = @$dimension[1] * 25.4 ?? 0;
                            $vol_weight = (((($l / 10) * ($w / 10) * ($h / 10)) / 5000) * 1.10) * 1000;
                        } else {
                            $vol_weight = 0;
                        }
                    }
                    $weight = @$dt->weight_calculate_other;
                    $wps = calculateWps($weight, $qty);
                    //                    ddWithUserId([54],$dt);
                }
            }


            $dt->weight = $weight;
            $dt->wps = $wps;
            $dt->qty = $qty;
            $dt->weightformailer = $weightformailer;
            $dt->vol_weight = $vol_weight;
            $dt->vol_weight_with_margin = $vol_weight * 1.13;
        }
    }
}


if (!function_exists('calculateFinalCost')) {
    function calculateFinalCost($dimensions, $micron, $productId, $qty, $totalPrice)
    {
        $area = calculateAreaForMylor($dimensions, $productId);

        $area = (float) $area / 10000;

        $gram = (int) $micron;

        $gramage = $gram + ($gram * 0.125);
        $weight = $area * $gramage;
        $weight = $weight * 1.13;

        $weightKg = calculateWps($weight, [$qty])[0];

        $finalCost = ($weightKg > 0) ? ((float) $totalPrice / $weightKg) : 0;

        return [
            'finalCost' => $finalCost,
            'weightKg' => $weightKg,
            'weight' => $weight,
            'area' => $area,
        ];
    }
}
if (!function_exists('countryWiseMachinesForMylar')) {
    function countryWiseMachinesForMylar()
    {
        return XmlMachine::where('file_type', 1)->where('status', 1)->pluck('id', 'country')->toArray();
    }
}

if (!function_exists('newdata')) {
    function newdata($dt, $qty)
    {
        $flatship = 0;
        if ($dt)
            $weightformailer = 0;
        $percentageused = 1.43;
        $vol_weight = 0;
        $weight = 0;
        if ($dt->type == 4) {
            $flatship = 1;
            $vol_weight = (((($dt->lenght / 10) * ($dt->width / 10) * ($dt->height / 10)) / 5000) * 1.10) * 1000;
        } elseif ($dt->type > 4) {
            $vol_weight = other_volumatic_weight($vol_weight);
        }
        if (@$dt->material->gram && @$dt->area) {
            $area = (float)$dt->area / 10000;
            $gramage = @$dt->material->gram;
            $weight = $area * $gramage;
        } elseif (@$dt->thickness_micro) {
            $area = (float)$dt->area / 10000;
            $gram = (int)$dt->thickness_micro;
            $gramage = $gram + ($gram * 0.125);
            $weight = $area * $gramage;
        } elseif (@$dt->weight_calculate_other) {
            $weight = @$dt->weight_calculate_other;
        }
        if ($dt->image == 156) {
            $area = (float)$dt->area / 10000;
            $gramage = @$dt->material->gram;
            $weightformailer = $area * ($gramage + 150);
            $wps = calculateWps($weightformailer, $qty);
            $vol_weight = $weightformailer;
        } else {
            $updated_weight = $weight * $percentageused;
            if ($flatship == 1) {
                $wps = calculateWps($updated_weight, $qty);
            } else {
                $wps = calculateWps($updated_weight, $qty);
            }
        }


        if ($dt->type > 4) {
            $dimension = json_decode($dt->dimension);
            $l = @$dimension[0] * 25.4 ?? 0;
            $w = @$dimension[1] * 25.4 ?? 0;
            $h = @$dimension[2] * 25.4 ?? 0;
            if ($l != 0 && $w != 0 && $h != 0) {
                $vol_weight = (((($l / 10) * ($w / 10) * ($h / 10)) / 5000) * 1.10) * 1000;
            } else {
                if (stripos(@$dt->usOrderdelImg->dimension_name, 'D') !== false) {
                    $dimension = json_decode($dt->dimension);
                    $l = @$dimension[0] * 25.4 ?? 0;
                    $w = @$dimension[1] * 25.4 ?? 0;
                    $h = @$dimension[1] * 25.4 ?? 0;
                    $vol_weight = (((($l / 10) * ($w / 10) * ($h / 10)) / 5000) * 1.10) * 1000;
                } else {
                    $vol_weight = 0;
                }
            }
        }
    }
}
if (!function_exists('other_volumatic_weight')) {
    function other_volumatic_weight($dt)
    {
        $vol_weight = 0;
        $dimension = json_decode($dt->dimension);
        $l = @$dimension[0] * 25.4 ?? 0;
        $w = @$dimension[1] * 25.4 ?? 0;
        $h = @$dimension[2] * 25.4 ?? 0;
        if ($l != 0 && $w != 0 && $h != 0) {
            $vol_weight = (((($l / 10) * ($w / 10) * ($h / 10)) / 5000) * 1.10) * 1000;
        } else {
            if (stripos(@$dt->usOrderdelImg->dimension_name, 'D') !== false) {
                $dimension = json_decode($dt->dimension);
                $l = @$dimension[0] * 25.4 ?? 0;
                $w = @$dimension[1] * 25.4 ?? 0;
                $h = @$dimension[1] * 25.4 ?? 0;
                $vol_weight = (((($l / 10) * ($w / 10) * ($h / 10)) / 5000) * 1.10) * 1000;
            } else {
                $vol_weight = 0;
            }
        }
        return $vol_weight;
    }
}
if (!function_exists('logoutSession')) {
    function logoutSession($sessionId = null)
    {
        if (!$sessionId) {
            $sessionId = session()->getId();
        }
        \App\Session::where("id", $sessionId)->update(["active" => 0]);
    }
}

if (!function_exists('syncUserLoginSession')) {
    /**
     * Upsert current DB session row (GPS, IP, user-agent, last_activity).
     * Multiple concurrent logins for the same user are allowed.
     */
    function syncUserLoginSession($userId, $sessionId, $ipAddress = null, $userAgent = null, $latitude = null, $longitude = null): void
    {
        if (!$userId || !$sessionId) {
            return;
        }

        $ipAddress = $ipAddress !== null ? $ipAddress : (request()->ip() ?: null);
        $userAgent = $userAgent !== null ? $userAgent : (request()->userAgent() ?: null);

        // Prefer explicit coords, else PHP session login coords.
        if (($latitude === null || $latitude === '') && session()->has('login_latitude')) {
            $latitude = session('login_latitude');
        }
        if (($longitude === null || $longitude === '') && session()->has('login_longitude')) {
            $longitude = session('login_longitude');
        }

        // Keep existing GPS on this session id if caller did not pass new coords.
        $existing = \App\Session::query()->where('id', $sessionId)->first();
        if (($latitude === null || $latitude === '' || $longitude === null || $longitude === '') && $existing) {
            if (
                $existing->latitude !== null && $existing->latitude !== ''
                && $existing->longitude !== null && $existing->longitude !== ''
            ) {
                $latitude = $existing->latitude;
                $longitude = $existing->longitude;
            }
        }

        // After session-id regenerate, inherit GPS from same user + IP + browser leftovers.
        if ($latitude === null || $latitude === '' || $longitude === null || $longitude === '') {
            $siblingQuery = \App\Session::query()
                ->where('user_id', $userId)
                ->where('id', '!=', $sessionId)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->where('latitude', '!=', '')
                ->where('longitude', '!=', '')
                ->where('latitude', '!=', 0)
                ->where('longitude', '!=', 0)
                ->orderByDesc('last_activity');

            if ($ipAddress !== null && $ipAddress !== '') {
                $siblingQuery->where('ip_address', $ipAddress);
            }
            if ($userAgent !== null && $userAgent !== '') {
                $siblingQuery->where('user_agent', $userAgent);
            }

            $sibling = $siblingQuery->first();
            if ($sibling) {
                $latitude = $sibling->latitude;
                $longitude = $sibling->longitude;
                if (! session()->has('login_latitude')) {
                    session([
                        'login_latitude' => (string) $latitude,
                        'login_longitude' => (string) $longitude,
                        'location_verified' => true,
                    ]);
                }
            }
        }

        // Last resort: today's activity_log GPS for same user + IP (browser GPS posts).
        if (($latitude === null || $latitude === '' || $longitude === null || $longitude === '')
            && class_exists(\App\ActivityLog::class)
        ) {
            $logQuery = \App\ActivityLog::query()
                ->where('user_id', $userId)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->where('latitude', '!=', '')
                ->where('longitude', '!=', '')
                ->whereDate('created_at', now()->toDateString())
                ->orderByDesc('id');
            if ($ipAddress !== null && $ipAddress !== '') {
                $logQuery->where('ip_address', $ipAddress);
            }
            $log = $logQuery->first();
            if ($log) {
                $latitude = $log->latitude;
                $longitude = $log->longitude;
            }
        }

        $payload = [
            'user_id' => $userId,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'last_activity' => time(),
            'active' => 1,
        ];

        // Only overwrite lat/long when we have real values (don't wipe existing).
        if ($latitude !== null && $latitude !== '' && $longitude !== null && $longitude !== '') {
            $payload['latitude'] = (string) $latitude;
            $payload['longitude'] = (string) $longitude;
        }

        \App\Session::updateOrCreate(
            ['id' => $sessionId],
            $payload
        );

        if (!session()->has('erp_login_at')) {
            session(['erp_login_at' => time()]);
        }

        // Do NOT deactivate other active sessions for the same user/IP/browser.
        // That was logging users out when they opened ERP from a second place
        // (office NAT often shares one IP; same Chrome UA is common).
        // Idle expiry + admin "Expire session" still clean old sessions.
    }
}

if (!function_exists('inActiveExpiredSessions')) {
    function inActiveExpiredSessions()
    {
        // Max session idle = 2 hours (120 minutes) unless config overrides.
        $sessionLifetime = (int) config('session.lifetime', 120);
        if ($sessionLifetime <= 0) {
            $sessionLifetime = 120;
        }
        $sessionLifetimeInSeconds = $sessionLifetime * 60;
        $lastActivityMinTime = time() - $sessionLifetimeInSeconds;

        DB::table('sessions')->where("last_activity", "<", $lastActivityMinTime)->update(["active" => 0]);

        $activeSessions = DB::table('sessions')->where("active", 0)->pluck("id")->toArray();
        if (!empty($activeSessions)) {
            DB::table('user_session_fcm_tokens')->whereIn("session_id", $activeSessions)->delete();
        }
    }
}

if (!function_exists('handleShipmentService')) {
    function handleShipmentService($types, $services)
    {

        $services = array_map('intval', $services);
        $types = array_map('intval', $types);

        $uniqueServices = array_unique($services);
        $uniqueTypes = array_unique($types);
        $isExWork = in_array(5, $uniqueServices) || in_array(10, $uniqueServices);

        if ($isExWork && count($uniqueServices) > 1) {
            return ["status" => false, "message" => "You Have To Select Unique Shipment Service in all Projects "];
        // } elseif ((!$isExWork && !in_array(9, $uniqueServices)) && in_array(4, $uniqueTypes)) {
        //     return ["status" => false, "message" => "You Have To Select Ex work in Rigid Boxes"];
        } else {
            return ["status" => true];
        }
    }
}

if (!function_exists('isDomainLive')) {
    function isDomainLive()
    {
        $url = getCurrentUrl();
        if ($url === "") {
            $host = gethostbyname(gethostname());
            if (str_starts_with($host, '192.')) {
                return false;
            } else {
                return true;
            }
        }
        $parsedUrl = parse_url($url, PHP_URL_HOST) ?? $url;

        // Check if domain contains "erp.print247.us", otherwise return false
        if (strpos($parsedUrl, 'erp.print247.us') === false) {
            return false;
        }

        $localHosts = ['127.0.0.1', 'localhost'];

        if (
            in_array($parsedUrl, $localHosts) || preg_match('/^192\.168\.\d{1,3}\.\d{1,3}$/', $parsedUrl) ||
            preg_match('/^10\.\d{1,3}\.\d{1,3}\.\d{1,3}$/', $parsedUrl)
        ) {
            return false;
        }
        $port = 80;
        $timeout = 5;
        $connection = @fsockopen($parsedUrl, $port, $errno, $errstr, $timeout);
        if ($connection) {
            fclose($connection);
            return true;
        } else {
            return false;
        }
    }
}

if (!function_exists('getShipmentChargesZohoProductId')) {
    function getShipmentChargesZohoProductId()
    {
        return "6374650000011404001";
    }
}

if (!function_exists('isExWorkInvoice')) {
    function isExWorkInvoice($invoice)
    {
        $isExWork = false;
        if ($invoice->invoice_type == 0 && is_numeric($invoice->po_num)) {
            $invoiceFirstDetail = $invoice->estimate_detail->first();
            if ($invoiceFirstDetail) {
                $json = $invoiceFirstDetail->json;
                if ($json) {
                    $json = json_decode($json, true);
                    $isExWork = isDetailIsExWork($json);
                }
            }
        }
        return $isExWork;
    }
}
if (!function_exists('isExWorkQuery')) {
    function isExWorkQuery($query)
    {

        $isExWork = false;
        $firstDetail = $query->order_Detail->first();
        if ($firstDetail) {
            $isExWork = isDetailIsExWork($firstDetail);
        }
        return $isExWork;
    }
}

if (!function_exists('isDetailIsExWork')) {
    function isDetailIsExWork($detail)
    {
        if (is_array($detail)) {
            $upsService = $detail['ups_service'] ?? null;
        } elseif (is_object($detail)) {
            $upsService = $detail->ups_service ?? null;
        } else {
            return false;
        }

        return in_array($upsService, [5, 10], false);
    }
}

if (!function_exists('getCurrentUrl')) {
    function getCurrentUrl()
    {
        $protocol = (@$_SERVER && is_array($_SERVER)) ? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') : "";
        return ($protocol != "" && @$_SERVER['HTTP_HOST']) ? ($protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) : "";
    }
}
if (!function_exists('transformArrayToKeyValue')) {
    function transformArrayToKeyValue($array, $value)
    {
        $result = [];
        foreach ($array as $item) {
            $result[$item->id] = $item->$value;
        }
        return $result;
    }
}
if (!function_exists('getfinishingfromdetails')) {
    function getfinishingfromdetails($detail)
    {
        $tearNotchFinishingAttribute = \App\FinishingAttribute::with("options")->where("name", "Tear Notch")->first();
        $tearNotchOptions = $tearNotchFinishingAttribute->options->pluck("name")->toArray();
        moveYesToIndexOne($tearNotchOptions);

        $hangHoleFinishingAttribute = \App\FinishingAttribute::with("options")->where("name", "Hang Hole")->first();
        $hangHoleOptions = $hangHoleFinishingAttribute->options->pluck("name")->toArray();
        $hangHoleOptions = array_filter($hangHoleOptions, function ($value) {
            return (strpos(strtolower($value), 'yes') !== false) || (strpos(strtolower($value), 'no') !== false);
        });
        moveYesToIndexOne($hangHoleOptions);
        $first = $detail->first && $detail->first != "null" ? json_decode($detail->first) : [];
        $glass = $detail->glass && $detail->glass != "null" ? json_decode($detail->glass) : [];
        $pasting = $detail->pasting && $detail->pasting != "null" ? json_decode($detail->pasting) : [];
        $cut = $detail->cut && $detail->cut != "null" ? json_decode($detail->cut) : [];
        $bossing = $detail->bossing && $detail->bossing != "null" ? json_decode($detail->bossing) : [];
        $newarray = [];
        foreach ($glass as $data) {
            $parts = explode(" + ", $data);
            $newarray = array_merge($newarray, $parts);
        }
        $glass = $newarray;
        $extra_finishes = $detail->extra_finishes && $detail->extra_finishes != "null" ? json_decode($detail->extra_finishes) : [];
        $zipper = $detail->zipper ? [$detail->zipper] : [];
        $tearNotch = $detail->tear_notch ? [$tearNotchOptions[$detail->tear_notch]] : [$tearNotchOptions[0]];
        $hangHole = $detail->hanghole ? [$hangHoleOptions[$detail->hanghole]] : [$hangHoleOptions[0]];
        $hangHoleValue = $detail->hanghole ? [$detail->hole] : [];
        return array_merge($first, $glass, $extra_finishes, $zipper, $tearNotch, $hangHole, $hangHoleValue, $pasting, $cut, $bossing);
    }
}

if (!function_exists('generateUniqueSerialForPdf')) {
    function generateUniqueSerialForPdf($id = null)
    {
        return generateUniqueSerialForTable("pdfs", $id);
    }
}
if (!function_exists('generateUniqueSerialForProject')) {
    function generateUniqueSerialForProject($id = null)
    {
        return generateUniqueSerialForTable("projects", $id);
    }
}
if (!function_exists('generateUniqueSerialForTable')) {
    function generateUniqueSerialForTable($table, $id = null)
    {
        if (!$id) {
            $id = rand(1, 20000);
        }
        $serial = generateRandomSerial($id);
        $pdfTable = DB::table($table);
        while (1) {
            $record = (clone $pdfTable)->where("serial", $serial)->first();
            if ($record) {
                $serial = generateRandomSerial($id);
            } else {
                break;
            }
        }
        return strtoupper($serial);
    }
}

if (!function_exists('generateRandomSerial')) {
    function generateRandomSerial($id)
    {
        $newString = generateStringForSerial();
        $inward_letter = generateLettersForSerial($id);
        return $inward_letter . uniqid() . $newString . date('Ymd');
    }
}


if (!function_exists('getCustomerFromOrderTaking')) {
    function getCustomerFromOrderTaking($order_taking)
    {
        //check key in object_key_exists
        if (property_exists($order_taking, 'customer')) {
            return $order_taking->customer;
        }else{
            return \App\Models\Customer::find($order_taking->customer_id)->withOutGlobalScopes();
        }
    }
}
if (!function_exists('generateStringForSerial')) {
    function generateStringForSerial()
    {
        $alphabet = range('A', 'Z');
        $randomLetter = $alphabet[rand(1, count($alphabet) - 1)];
        $randomNumber1 = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        $seventhAlphabet = $alphabet[6];
        $randomNumber2 = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        $randomNumber3 = str_pad(rand(0, 9), 1, '0', STR_PAD_LEFT);
        return "$randomNumber3$randomLetter$randomNumber1$seventhAlphabet$randomNumber2";
    }
}
if (!function_exists('generateLettersForSerial')) {
    function generateLettersForSerial($id)
    {
        $digits_array = str_split((string)$id);
        $digit_letter_mapping = range('A', 'Z');
        $letters_array = array_map(function ($digit) use ($digit_letter_mapping) {
            return $digit_letter_mapping[(int)$digit];
        }, $digits_array);
        return implode('', $letters_array);
    }
}

if (!function_exists('removeValueFromArray')) {
    function removeValueFromArray($array, $value)
    {
        while (($key = array_search($value, $array)) !== false) {
            unset($array[$key]);
        }
        return array_values($array); // Reindex the array
    }
}
if (!function_exists('shipment_rate_find')) {
    function shipment_rate_find($order_detail, $country_id)
    {
        $countries = ["pak", "china", "usa"];
        $country = CountrySource::find($country_id);
        $countryName = strtolower($country->name);

        $selectedCountry = array_filter($countries, function ($country) use ($countryName) {
            return strpos($countryName, $country) !== false;
        });
        $selectedCountry = array_values($selectedCountry);
        $country = $selectedCountry[0];

        $mainarray = [];
        $shipment_services = UpsShipmentService::with('shipmentCosts')->where("status", "active")->get();
        $weight = $order_detail->wps;
        $date = date('Y-m-d');
        $fuelSubCharge = DhlFuelSubcharge::where('from', '<=', $date)
            ->where('to', '>=', $date)
            ->first("rate")
            ?? DhlFuelSubcharge::latest()->first("rate");
        foreach ($weight as $key => $value) {
            $qty = $order_detail->qty[$key];
            $newShipment = [];
            foreach ($shipment_services as $single_service) {
                // Adjust weight if unit is "lb"
                $value_new = ($single_service->unit == "lb") ? (int)($value * 2.20462) + 1 : (int)$value + 1;

                $shipmentCost = $single_service->shipmentCosts->where("from", "<=", $value_new)
                    ->where("to", ">=", $value_new)
                    ->first()
                    ?? $single_service->shipmentCosts->where("from", $value_new)
                    ->where("to", $value_new)
                    ->first();

                // Check if shipmentCost is not null before accessing its properties
                if ($shipmentCost) {
                    $countryRate = $shipmentCost[$country . "_total"] ?? 0;

                    // Special rate calculation for rate ID 9
                    if ($single_service->id == 9 && $value_new > 70) {
                        $countryRate = $countryRate * 2 * $value_new;
                    }


                    $rate_fuel = $fuelSubCharge->rate ?? 0;

                    // Calculate the shipment cost including fuel surcharge for specific rate ID
                    if ($single_service->id == 9) {
                        $newShipment[$single_service->id] = $countryRate + (($countryRate / 100) * $rate_fuel);
                    } // Regular calculation for rate ID 2
                    elseif ($single_service->id == 2) {
                        $newShipment[$single_service->id] = $countryRate * $value_new;
                    } // General calculation for other rates
                    else {
                        if ($shipmentCost->from >= 151) {
                            $countryRate *= $value_new;
                        }
                        $countryRate = ($countryRate / $qty);
                        $fix_rate_misc = FixCharge::where('key_name', 'misc_charge')->first();
                        $countryRate = rate_fuel($countryRate, $fix_rate_misc, $rate_fuel) * $qty;
                        $newShipment[$single_service->id] = $countryRate;
                    }
                } else {

                    $newShipment[$single_service->id] = 0;
                }
            }
            $mainarray[$key] = $newShipment;
        }
        return $mainarray;
    }
}

if (!function_exists('rate_fuel')) {
    function rate_fuel($rate, $fix_rate_misc, $rate_fuel)
    {
        // Apply misc charge percentage and fuel surcharge
        $ratenew = $rate + ($rate * ($fix_rate_misc->percentage / 100));
        return $ratenew + ($ratenew * $rate_fuel / 100);
    }
}

if (!function_exists('_O_PricesFinishes')) {
    function _O_PricesFinishes()
    {
        $xmlMachines = XmlMachine::pluck("machine_inflow_name")->toArray();
        $finishingOption = \App\FinishingOption::with("finishing_source_prices")->where('file_type', 2)->first();
        dd($xmlMachines, $finishingOption);
    }
}

if (!function_exists('getComparisonAttributes')) {
    function getComparisonAttributes($oldValue, $newValue)
    {
        $oldValue = round($oldValue, 3);
        $newValue = round($newValue, 3);
        if ($newValue > $oldValue) {
            return ['color' => 'green', 'icon' => '<i class="fa-solid fa-arrow-up"></i>'];
        } elseif ($newValue < $oldValue) {
            return ['color' => 'red', 'icon' => '<i class="fa-solid fa-arrow-down"></i>'];
        } else {
            return ['color' => 'yellow', 'icon' => '='];
        }
    }
}


if (!function_exists('mylorFinishNamesByIds')) {
    function mylorFinishNamesByIds(array $ids)
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (empty($ids)) {
            return [];
        }

        return DB::table('finishing_options')->whereIn('id', $ids)->pluck('name', 'id')->toArray();
    }
}

if (!function_exists('mylorBagUsaPricingDiagnosticsForDetail')) {
    function mylorBagUsaPricingDiagnosticsForDetail($detail)
    {
        $blockers = [];
        $detail->loadMissing(['usOrderdelImg', 'material', 'all_finishing.finish_name']);

        $productName = $detail->usOrderdelImg->img_name ?? ('Product #' . (int) $detail->image);
        $materialName = $detail->material->product_name ?? ('Material #' . (int) $detail->board_id);
        $metrics = mylorBagDimensionMetrics($detail, 'Cw - Digital');

        $usedFinishIds = $detail->all_finishing->pluck('finishing_id')->map(fn($id) => (int) $id)->toArray();
        foreach ([102, 103, 104, 105] as $excludeId) {
            $usedFinishIds = array_values(array_filter($usedFinishIds, fn($id) => $id !== $excludeId));
        }
        $finishNamesById = mylorFinishNamesByIds($usedFinishIds);

        if (!is_mylor_plan_product($detail, 'Cw - Digital')) {
            $blockers[] = 'Bag style "' . $productName . '" is not allowed for USA.';
        }

        $cwMachine = \App\XmlMachine::where('name', 'Cw - Digital')->where('status', 1)->first();
        $unsupportedFinishIds = [];
        if (!$cwMachine) {
            $blockers[] = 'USA machine is not set up in system.';
        } else {
            $cwMachine->load('location.location_wise_material', 'location.location_wise_finishing');
            $machineMaterialIds = $cwMachine->location->location_wise_material->pluck('material_id')->map(fn($id) => (int) $id)->toArray();
            if (!in_array((int) $detail->board_id, $machineMaterialIds, true)) {
                $blockers[] = 'Material "' . $materialName . '" is not allowed on USA machine.';
            }

            $machineFinishIds = $cwMachine->location->location_wise_finishing->pluck('finishing_id')->map(fn($id) => (int) $id)->toArray();
            $unsupportedFinishIds = array_values(array_diff($usedFinishIds, $machineFinishIds));
            if (!empty($unsupportedFinishIds)) {
                $unsupportedNames = [];
                foreach ($unsupportedFinishIds as $finishId) {
                    $unsupportedNames[] = $finishNamesById[$finishId] ?? ('Finish #' . $finishId);
                }
                $blockers[] = 'Finish not allowed: ' . implode(', ', $unsupportedNames) . '.';
            }
        }

        $hasZipperFinish = false;
        foreach ($detail->all_finishing as $queryFinish) {
            if (stripos($queryFinish->finish_name->name ?? '', 'zipper') !== false) {
                $hasZipperFinish = true;
                break;
            }
        }

        $machinesUsed = json_decode($detail->machineused ?? '[]', true) ?: [];
        if (!empty($detail->zipper) && !in_array('Cw - Digital', $machinesUsed, true) && !$hasZipperFinish) {
            $blockers[] = 'Zipper "' . $detail->zipper . '" â€” USA machine not matched.';
        }

        $heightRuleFinishIds = [80, 81, 82];
        $usedHeightRuleIds = array_values(array_intersect($usedFinishIds, $heightRuleFinishIds));
        if (!empty($usedHeightRuleIds) && $metrics['h_inch'] < 4) {
            $finishLabel = [];
            foreach ($usedHeightRuleIds as $finishId) {
                $finishLabel[] = $finishNamesById[$finishId] ?? ('Finish #' . $finishId);
            }
            $blockers[] = implode(', ', $finishLabel) . ' needs height 4" or more (current: ' . $metrics['h_inch'] . '").';
        }

        if ($metrics['width_with_gripper'] > 1100) {
            $blockers[] = 'Bag is too wide for USA roll (max 1100 mm).';
        }

        if (!in_array('Cw - Digital', $machinesUsed, true) && empty($blockers)) {
            $blockers[] = 'USA machine (Cw - Digital) is not available for this job.';
        }
        $usedfinish = $detail->all_finishing->pluck('finishing_id')->toArray();

        $incompatiblePlans = \App\MylorPlan::where('query_detail_id', $detail->id)->where('compitable', 0)->count();
        $totalPlans = \App\MylorPlan::where('query_detail_id', $detail->id)->count();
        if ($totalPlans > 0 && $incompatiblePlans === $totalPlans) {
            if (in_array(80, $usedfinish) || in_array(81, $usedfinish) || in_array(82, $usedfinish)) {
                $dimensionsArr = [];
                foreach ($detail->dimensions_as_array as $dimension) {
                    $dimensionsArr[$dimension['name']] = $dimension['inch'];
                }
                $h = $dimensionsArr['H'] ?? ($dimensionsArr['h'] ?? 0);
                if ($h >= 4) {
                    $compitableInUsa1 = 1;
                } else {
                    $blockers[] = 'Zipper Height less then 4 inch   .';
                }
            }
        }

        return array_values(array_unique($blockers));
    }
}

if (!function_exists('mylorUpsIssueReasonForDetail')) {
    function mylorUpsIssueReasonForDetail($detail)
    {
        $metrics = mylorBagDimensionMetrics($detail, 'Cw - Digital');

        if ($metrics['width_with_gripper'] > 1100) {
            return 'Bag is too wide for USA plan (max 1100 mm).';
        }

        return 'SKU qty cannot fit on roll â€” change qty or bag size.';
    }
}

if (!function_exists('collectMylorBagUsaPricingBlockersByDetail')) {
    /**
     * @param array<int, bool> $notmatchByDetail query_detail_id => tier/plan mismatch
     * @return array<int, string[]>
     */
    function collectMylorBagUsaPricingBlockersByDetail($order_taking, $newdevusaprice, array $notmatchByDetail = [])
    {
        $firstDetail = $order_taking->order_Detail[0] ?? null;
        if (!$firstDetail || (int) $firstDetail->type !== 2) {
            return [];
        }

        $byDetail = [];

        if ($newdevusaprice === 'ups issue') {
            foreach ($order_taking->order_Detail as $detail) {
                $blockers = mylorBagUsaPricingDiagnosticsForDetail($detail);
                $blockers[] = mylorUpsIssueReasonForDetail($detail);
                $byDetail[$detail->id] = array_values(array_unique($blockers));
            }

            return $byDetail;
        }

        if (!$newdevusaprice || !is_object($newdevusaprice)) {
            foreach ($order_taking->order_Detail as $detail) {
                $byDetail[$detail->id] = ['USA plan could not be calculated.'];
            }

            return $byDetail;
        }

        foreach ($order_taking->order_Detail as $detail) {
            $blockers = mylorBagUsaPricingDiagnosticsForDetail($detail);
            $detailNotmatch = $notmatchByDetail[$detail->id] ?? false;

            $machinePricing = $newdevusaprice->pricing_data[$detail->id] ?? [];

            if (!isset($machinePricing['Cw - Digital'])) {
                $available = array_keys($machinePricing);
                if (empty($available)) {
                    $planCount = \App\MylorPlan::where('query_detail_id', $detail->id)->count();
                    if ($planCount === 0) {
                        //                        $blockers[] = 'No USA production plan found.';
                    } else {
                        //                        $blockers[] = 'USA machine price is missing.';
                    }
                } else {
                    //                    $blockers[] = 'USA machine price missing (other machines: ' . implode(', ', $available) . ').';
                }
            } elseif ($detailNotmatch) {
                $missingTiers = [];
                for ($i = 0; $i < 3; $i++) {
                    if (empty($machinePricing['Cw - Digital']['plan_id'][$i])) {
                        $missingTiers[] = 'Tier ' . ($i + 1);
                    }
                }
                if (!empty($missingTiers)) {
                    //                    $blockers[] = 'USA price missing for ' . implode(', ', $missingTiers) . '.';
                }
            }

            if (!$detailNotmatch && empty($newdevusaprice->pricing_data)) {
                $blockers[] = 'No USA pricing data was generated.';
            }

            if (empty($blockers)) {
                $blockers[] = 'USA price is not available.';
            }

            $byDetail[$detail->id] = array_values(array_unique($blockers));
        }

        return $byDetail;
    }
}

if (!function_exists('collectMylorBagUsaPricingBlockers')) {
    function collectMylorBagUsaPricingBlockers($order_taking, $newdevusaprice, $notmatch = false)
    {
        if (is_array($notmatch)) {
            $notmatchByDetail = $notmatch;
        } else {
            $notmatchByDetail = [];
            foreach ($order_taking->order_Detail ?? [] as $detail) {
                $notmatchByDetail[$detail->id] = (bool) $notmatch;
            }
        }

        $byDetail = collectMylorBagUsaPricingBlockersByDetail($order_taking, $newdevusaprice, $notmatchByDetail);
        $merged = [];
        foreach ($byDetail as $reasons) {
            $merged = array_merge($merged, $reasons);
        }

        return array_values(array_unique($merged));
    }
}

if (!function_exists('resolveMylorBagUsaPricingUnavailableReason')) {
    function resolveMylorBagUsaPricingUnavailableReason($order_taking, $newdevusaprice, $notmatch = false)
    {
        $reasons = collectMylorBagUsaPricingBlockers($order_taking, $newdevusaprice, $notmatch);

        return $reasons ? implode(' ', $reasons) : null;
    }
}

if (!function_exists('formatMylorBagUsaPricingReasonsHtml')) {
    function formatMylorBagUsaPricingReasonsHtml($reasons)
    {
        if (empty($reasons)) {
            return '';
        }
        if (is_string($reasons)) {
            $reasons = [$reasons];
        }

        $items = array_map(fn($reason) => '<li style=" font-size: 11px; font-weight: 700; color: black; ">' . e($reason) . '</li>', $reasons);

        return '<ul style="margin:8px 0 0 18px;padding:0;">' . implode('', $items) . '</ul>';
    }
}

if (!function_exists('alertMylorUsaPricingUnavailable')) {
    function alertMylorUsaPricingUnavailable($pricingusa, $pricingusa_reason = null)
    {
        if (!empty($pricingusa)) {
            return '';
        }

        $reasons = is_array($pricingusa_reason) ? $pricingusa_reason : ($pricingusa_reason ? [$pricingusa_reason] : []);
        if (empty($reasons)) {
            return '';
        }

        return '<div class="alert alert-warning" role="alert" style="margin:12px 0;font-size:14px;">'
            . formatMylorBagUsaPricingReasonsHtml($reasons)
            . '</div>';
    }
}

if (!function_exists('check_ip')) {
    function check_ip()
    {
        $fastIp = DB::table("imp_urls")->orderBy("sort_order", "asc")->first();
        return @$fastIp->name;

        $urls = \App\ImpUrl::orderBy('sort_order', 'asc')->pluck('name')->toArray();

        foreach ($urls as $url) {
            $dynamicurl = $url . "/inflow_input/ping.php";
            $ch = curl_init($dynamicurl);
            curl_setopt($ch, CURLOPT_NOBODY, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 1);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode >= 200 && $httpCode < 400) {
                return $url; // First working URL return karte hi function exit
            }
        }

        return null; // Koi bhi working URL na mile to null return karega
    }
}

if (!function_exists('finishes')) {
    function finishes($finishes)
    {

        $main_column = ['zipper_st', 'zipper_cr', 'spot_uv', 'd3_spot_uv', 'gloss_lamination', 'softtouch_lamination', 'matt_lamination', 'panton_clr', 'foiling'];
        $main_column = array_fill_keys($main_column, 0);
        foreach ($finishes as $finish) {
            if (stripos($finish, 'standard') !== false) {
                $main_column['zipper_st'] = 1;
            } elseif (stripos($finish, 'zipper') !== false) {
                $main_column['zipper_cr'] = 1;
            }
            $normalized = strtolower(str_replace(['-', '_'], ' ', $finish));

            if (strpos($normalized, 'spot uv') !== false && strpos($normalized, '3d') === false) {
                $main_column['spot_uv'] = 1;
            } elseif (strpos($normalized, '3d') !== false && strpos($normalized, 'spot uv') !== false) {
                $main_column['d3_spot_uv'] = 1;
            }

            if (strpos($normalized, 'gloss') !== false) {
                $main_column['gloss_lamination'] = 1;
            }

            if (strpos($normalized, 'matt') !== false || strpos($normalized, 'matte') !== false) {
                $main_column['matt_lamination'] = 1;
            }

            if (strpos($normalized, 'softtouch') !== false || strpos($normalized, 'soft touch') !== false) {
                $main_column['softtouch_lamination'] = 1;
            }
            if (strpos($normalized, 'foil') !== false) {
                $main_column['foiling'] = 1;
            }
            if (strpos($normalized, 'panton') !== false || strpos($normalized, 'pantone') !== false) {
                $main_column['panton_clr'] = 1;
            }
        }
        return $main_column;
    }
}

if (!function_exists('formatVal')) {
    function formatVal($val)
    {
        return ($val ?? 0) == 0 ? '-' : $val;
    }
}
if (!function_exists('savePrintingLabourTime')) {
    function savePrintingLabourTime()
    {
        $client = new \Google_Client(); // Fully qualified name
        $client->setApplicationName('Laravel Google Sheet Reader');
        $client->setScopes([Google_Service_Sheets::SPREADSHEETS_READONLY]);
        $client->setAuthConfig(storage_path('app/credentials/google-sheets.json'));
        $client->setAccessType('offline');

        $service = new Google_Service_Sheets($client);

        // ðŸ”— Replace with your actual Google Sheet ID
        $spreadsheetId = '1XtweaKILyPhT35t7t6PpGwgevDcIyJrLtp1Tc_3H8wM';
        $range = 'Printing labour time!A1:D100';

        // Fetch data
        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
        $values = $response->getValues();

        $headers = array_shift($values); // First row as headers
        $formatted = [];

        if (!empty($values)) {
            $headers = array_shift($values);

            foreach ($values as $row) {
                // Pad row to match headers length
                $paddedRow = array_pad($row, count($headers), null);

                // Double check lengths match before combining
                if (count($headers) === count($paddedRow)) {
                    $formatted[] = array_combine($headers, $paddedRow);
                }
            }
        }
        //        dd($formatted);
        foreach ($formatted as $singleformat) {
            $data = PrintingLabourTime::where('finishing', $singleformat['Finishing'])->first();
            $data->finishing = $singleformat['Finishing'];
            $data->multiplyer = $singleformat['Multiplyer'];
            $data->make_ready_time = $singleformat['Make Ready Time (min)'];
            $data->reduction_time = $singleformat['Reduction time'];
            $data->save();
        }
    }
}
if (!function_exists('savePouchMakingLabourTime')) {
    function savePouchMakingLabourTime()
    {
        $client = new \Google_Client(); // Fully qualified name
        $client->setApplicationName('Laravel Google Sheet Reader');
        $client->setScopes([Google_Service_Sheets::SPREADSHEETS_READONLY]);
        $client->setAuthConfig(storage_path('app/credentials/google-sheets.json'));
        $client->setAccessType('offline');

        $service = new Google_Service_Sheets($client);

        // ðŸ”— Replace with your actual Google Sheet ID
        $spreadsheetId = '1XtweaKILyPhT35t7t6PpGwgevDcIyJrLtp1Tc_3H8wM';
        $range = 'Pouch Labor Time!A1:D100';

        // Fetch data
        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
        $values = $response->getValues();

        $headers = array_shift($values); // First row as headers
        $formatted = [];

        if (!empty($values)) {
            $headers = array_shift($values);

            foreach ($values as $row) {
                // Pad row to match headers length
                $paddedRow = array_pad($row, count($headers), null);

                // Double check lengths match before combining
                if (count($headers) === count($paddedRow)) {
                    $formatted[] = array_combine($headers, $paddedRow);
                }
            }
        }
        //        dd($formatted);
        foreach ($formatted as $singleformat) {
            $data = \App\ColorwingPouchLabourTime::where('mylor_bag_type', $singleformat['Mylor Bag type'])->first();
            $data->mylor_bag_type = $singleformat['Mylor Bag type'];
            $data->multiplyer = $singleformat['Multiplyer'];
            $data->time_consumes = $singleformat['Time Consuption (min)'];
            $data->speed_reduction = $singleformat['Speed Reduction'];
            $data->save();
        }
    }
}
if (!function_exists('saveSlitingData')) {
    function saveSlitingData()
    {
        $client = new \Google_Client(); // Fully qualified name
        $client->setApplicationName('Laravel Google Sheet Reader');
        $client->setScopes([Google_Service_Sheets::SPREADSHEETS_READONLY]);
        $client->setAuthConfig(storage_path('app/credentials/google-sheets.json'));
        $client->setAccessType('offline');

        $service = new Google_Service_Sheets($client);

        // ðŸ”— Replace with your actual Google Sheet ID
        $spreadsheetId = '1XtweaKILyPhT35t7t6PpGwgevDcIyJrLtp1Tc_3H8wM';
        $range = 'Sliting labor!A3:D200';

        // Fetch data
        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
        //            dd($response);

        $values = $response->getValues();

        $headers = array_shift($values); // First row as headers
        $formatted = [];

        if (!empty($values)) {
            $headers = array_shift($values);

            foreach ($values as $row) {
                // Pad row to match headers length
                $paddedRow = array_pad($row, count($headers), null);

                // Double check lengths match before combining
                if (count($headers) === count($paddedRow)) {
                    $formatted[] = array_combine($headers, $paddedRow);
                }
            }
        }
        //        dd($formatted);
        foreach ($formatted as $singleformat) {
            $data = \App\SlitingLabourTime::where('finishing', $singleformat[0])->first();
            $data->finishing = $singleformat[0];
            $data->multiplyer = $singleformat[1];
            $data->make_ready_time = $singleformat[2];
            $data->reduction_time = $singleformat[3];
            $data->save();
        }
    }
}
if (!function_exists('saveMachineConfigration')) {
    function saveMachineConfigration()
    {
        $client = new \Google_Client(); // Fully qualified name
        $client->setApplicationName('Laravel Google Sheet Reader');
        $client->setScopes([Google_Service_Sheets::SPREADSHEETS_READONLY]);
        $client->setAuthConfig(storage_path('app/credentials/google-sheets.json'));
        $client->setAccessType('offline');

        $service = new Google_Service_Sheets($client);

        // ðŸ”— Replace with your actual Google Sheet ID
        $spreadsheetId = '1XtweaKILyPhT35t7t6PpGwgevDcIyJrLtp1Tc_3H8wM';
        $response1 = $service->spreadsheets_values->get($spreadsheetId, "'Slitting'!E1:E1");
        $data1 = $response1->getValues();
        $sliting_speed = $data1[0][0];

        $response2 = $service->spreadsheets_values->get($spreadsheetId, "'Slitting'!H17:H17");
        $data2 = $response2->getValues();
        $slitting_cost = $data2[0][0];

        $response3 = $service->spreadsheets_values->get($spreadsheetId, "'Pouch Making'!E1:E1");
        $data3 = $response3->getValues();
        $pouch_speed = $data3[0][0];

        $response4 = $service->spreadsheets_values->get($spreadsheetId, "'Pouch Making'!H17:H17");
        $data4 = $response4->getValues();
        $pouch_cost = $data4[0][0];


        $response5 = $service->spreadsheets_values->get($spreadsheetId, "'Cw -Digital Printing'!E1:E1");
        $data5 = $response5->getValues();
        $printing_speed = $data5[0][0];

        $response6 = $service->spreadsheets_values->get($spreadsheetId, "'Cw -Digital Printing'!I17:I17");
        $data6 = $response6->getValues();
        $printing_cost = $data6[0][0];


        $machine = XmlMachine::find(17);
        $machine->pouch_per_min_cost = $pouch_cost;
        $machine->pouch_optimum_speed = $pouch_speed;
        $machine->printing_per_min_cost = $printing_cost;
        $machine->printing_optimum_speed = $printing_speed;
        $machine->sliting_per_min_cost = $slitting_cost;
        $machine->sliting_optimum_speed = $sliting_speed;
        $machine->save();
    }
}

if (!function_exists('saveMylarSheetForPricing')) {
    function saveMylarSheetForPricing($spreadsheetId)
    {

        $client = new \Google_Client(); // Fully qualified name
        $client->setApplicationName('Laravel Google Sheet Reader');
        $client->setScopes([Google_Service_Sheets::SPREADSHEETS_READONLY]);
        $client->setAuthConfig(storage_path('app/credentials/google-sheets.json'));
        $client->setAccessType('offline');

        $service = new Google_Service_Sheets($client);

        // ðŸ”— Replace with your actual Google Sheet ID
        $range = 'api!A1:H200';
        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
        $values = $response->getValues();

        $formatted = [];

        if (!empty($values)) {
            foreach ($values as $row) {
                if (is_array($row) && count($row) > 0) {
                    $finish_id = $row[0];
                    if (!(stripos("id", $finish_id) !== false)) {
                        $finish_id = $finish_id == "" ? null : $finish_id;
                        $finishing = $row[1];
                        $multiplyer = $row[2];
                        $make_ready_time = $row[3];
                        $reduction_time = $row[4];
                        $tag = $row[5];
                        $type = $row[6];
                        $machine_id = $row[7];
                        $record = \App\MylarSheetForPricing::where("tag", $tag)->where("type", $type)->where("machine_id", $machine_id);
                        if ($finish_id != null) {
                            $data = (clone $record)->where("finish_id", $finish_id)->first();
                        } else {
                            $data = null;
                        }
                        if (!$data) {
                            $data = (clone $record)->where("finishing", $finishing)->first();
                        }
                        if (!$data) {
                            $data = new \App\MylarSheetForPricing();
                        }
                        $data->finish_id = $finish_id;
                        $data->finishing = $finishing;
                        $data->multiplyer = $multiplyer;
                        $data->make_ready_time = $make_ready_time;
                        $data->reduction_time = $reduction_time;
                        $data->tag = $tag;
                        $data->type = $type;
                        $data->machine_id = $machine_id;
                        $data->save();
                    }
                }
            }
        }
    }
}

if (!function_exists('printingMachinePricesForBoxes')) {
    function printingMachinePricesForBoxes()
    {
        $client = new \Google_Client(); // Fully qualified name
        $client->setApplicationName('Laravel Google Sheet Reader');
        $client->setScopes([Google_Service_Sheets::SPREADSHEETS_READONLY]);
        $client->setAuthConfig(storage_path('app/credentials/google-sheets.json'));
        $client->setAccessType('offline');

        $service = new Google_Service_Sheets($client);

        // ðŸ”— Replace with your actual Google Sheet ID
        $spreadsheetId = '1OziOn2AyDIwtpzEIeN3ORmmAw1UMIum71pK0Ke4QHZg';
        $range = 'table!A1:Z1000';
        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
        $values = $response->getValues();


        $columns = [];

        if (!empty($values)) {
            foreach ($values as $key => $row) {
                if (is_array($row) && count($row) > 0) {
                    if ($key == 0) {
                        $columns = $row;
                    } else {
                        $record = \App\HpIndigoPricing::find($row[0]) ?? new \App\HpIndigoPricing();
                        foreach ($row as $item_Key => $item) {
                            if ($item != "") {
                                $col = $columns[$item_Key];
                                $record->$col = $item;
                            }
                        }
                        $record->save();
                    }
                }
            }
        }
    }
}

if (!function_exists('saveMachineSettings')) {
    function saveMachineSettings($spreadsheetId)
    {

        $client = new \Google_Client(); // Fully qualified name
        $client->setApplicationName('Laravel Google Sheet Reader');
        $client->setScopes([Google_Service_Sheets::SPREADSHEETS_READONLY]);
        $client->setAuthConfig(storage_path('app/credentials/google-sheets.json'));
        $client->setAccessType('offline');

        $service = new Google_Service_Sheets($client);

        // ðŸ”— Replace with your actual Google Sheet ID
        $range = 'Configration Machine!A2:J20';
        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
        $values = $response->getValues();

        $headers = array_shift($values); // First row as headers

        $formatted = [];

        if (!empty($values)) {
            foreach ($values as $row) {
                if (is_array($row) && count($row) > 0) {
                    $id = $row[0];
                    $machine = XmlMachine::find($id);
                    if ($machine) {
                        $machine->pouch_per_min_cost = @$row[2];
                        $machine->pouch_optimum_speed = @$row[3];
                        $machine->printing_per_min_cost = @$row[4];
                        $machine->printing_optimum_speed = @$row[5];
                        $machine->sliting_per_min_cost = @$row[6];
                        $machine->sliting_optimum_speed = @$row[7];
                        $machine->lamination_speed = @$row[8];
                        $machine->lamination_cost = @$row[9];
                        $machine->save();
                    }
                }
            }
        }
    }
}


if (!function_exists('getDeviceInfo')) {
    function getDeviceInfo()
    {
        $deviceDetector = new \App\Repositories\DeviceDetectorRepository();
        return $deviceDetector->getDeviceInfo();
    }
}
if (!function_exists('selectMylorSlab')) {
    function selectMylorSlab($qty)
    {
        $slab = ceil($qty / 10000);
        return $slab * 10000;
    }
}
if (!function_exists('processingSizeSameMachine')) {
    function processingSizeSameMachine($query_id)
    {
        $query = \App\Models\UsCustomerOrderLastest::find($query_id);
        foreach ($query->plans as $plan) {
            if (stripos($plan->xml_file_name, "Komori") !== false) {
                $find = ['US_Komori_29x41_4', 'US_Komori_29x41_6'];
                $replace = 'PK_SM102_29X41_5_color_5';
                $xml_name = $plan->xml_file_name;
                foreach ($find as $needle) {
                    if (stripos($xml_name, $needle) !== false) {
                        $xml_name = str_ireplace($needle, $replace, $xml_name);
                    }
                }
                $secondplan = ProjectCalculation::where('xml_file_name', $xml_name)->first();
                $alllaoyoutids = $secondplan->layouts->pluck('id')->toArray();
                $placeobjectdelete = \App\XmlPlacedObject::wherein('xml_layout_id', $alllaoyoutids)->delete();
                $layoutdelete = \App\XmlLayout::wherein('id', $alllaoyoutids)->delete();

                $secondplan->status = $plan->status;
                $secondplan->finish_time = $plan->finish_time;
                $secondplan->active = 1;
                $secondplan->post = 1;
                $secondplan->save();
                foreach ($plan->layouts as $singlelayout) {
                    $image = $singlelayout->getRawOriginal('image');
                    $layoutPath = strstr($image, 'Layouts/');

                    $newImagePath = str_replace($plan->xml_file_name, $secondplan->xml_file_name, $layoutPath);
                    $layout = new \App\XmlLayout();
                    $layout->query_id = $singlelayout->query_id;
                    $layout->tier = $singlelayout->tier;
                    $layout->CutSheetSize = $singlelayout->CutSheetSize;
                    $layout->Copies = $singlelayout->Copies;
                    $layout->CuttingLength = $singlelayout->CuttingLength;
                    $layout->CreasingLength = $singlelayout->CreasingLength;
                    $layout->SheetUsage = $singlelayout->SheetUsage;
                    $layout->WastageCopies = $singlelayout->WastageCopies;
                    $layout->project_id = $secondplan->id;
                    $layout->image = $newImagePath;
                    $layout->Workstyle = $singlelayout->Workstyle;
                    $layout->PerforationLength = $singlelayout->PerforationLength;
                    $layout->TotalStationsCount = $singlelayout->TotalStationsCount;
                    $layout->same_die = $singlelayout->same_die;
                    $layout->layout = $singlelayout->layout;
                    $layout->copy_from = $singlelayout->id;
                    $layout->save();
                    foreach ($singlelayout->placedObjects as $singlePlaceObject) {
                        $placeobject = new \App\XmlPlacedObject();
                        $placeobject->xml_layout_id = $layout->id;
                        $placeobject->ProductID = $singlePlaceObject->ProductID;
                        $placeobject->tier = $singlePlaceObject->tier;
                        $placeobject->ComponentName = $singlePlaceObject->ComponentName;
                        $placeobject->Ups = $singlePlaceObject->Ups;
                        $placeobject->AreaUsage = $singlePlaceObject->AreaUsage;
                        $placeobject->RequiredCopies = $singlePlaceObject->RequiredCopies;
                        $placeobject->ProducedCopies = $singlePlaceObject->ProducedCopies;
                        $placeobject->order_no = $singlePlaceObject->order_no;
                        $placeobject->sku_id = $singlePlaceObject->sku_id;
                        $placeobject->save();
                    }
                }
                $secondplan = ProjectCalculation::with('layouts')->where('xml_file_name', $xml_name)->first();


                //                dd($plan,$xml_name,$secondplan,$placeobjectdelete,$layoutdelete);


            }
        }
        cloneQueryLayout($query_id);
    }
}


if (!function_exists('cloneQueryLayout')) {
    function cloneQueryLayout($queryId)
    {
        $query = \App\Models\UsCustomerOrderLastest::with("xmlLayouts")->find($queryId);
        if ($query) {
            $layouts = $query->xmlLayouts->where("copy_from", "!=", null);
            foreach ($layouts as $layout) {
                cloneLayoutImage($layout->copy_from, $layout->id);
            }
        } else {
            Log::error("Query Id " . $queryId . " not found");
        }
    }
}


if (!function_exists('cloneLayoutImage')) {
    function cloneLayoutImage($imageLayoutId, $newLayoutId)
    {
        // Get the source layout
        $layout = DB::table("xml_layouts")->where("id", $imageLayoutId)->first();

        // Get the destination layout
        $newLayout = DB::table("xml_layouts")->where("id", $newLayoutId)->first();

        // Define source and destination full paths
        $sourcePath = storage_path("app/public/" . $layout->image);
        $destinationPath = storage_path("app/public/" . $newLayout->image);

        // Ensure the destination directory exists
        $destinationDir = dirname($destinationPath);
        if (!file_exists($destinationDir)) {
            mkdir($destinationDir, 0775, true);
        }

        // Copy the file if it exists
        if (file_exists($sourcePath)) {
            copy($sourcePath, $destinationPath);
        } else {
            Log::error("Source file not found: " . $sourcePath);
        }
    }
}


if (!function_exists('getDescriptionFromQueryDetail')) {
    function getDescriptionFromQueryDetail($detail)
    {

        $material = @$detail->material ? @$detail->material->product_name : null;
        $material = $material ? "Material: $material, " : "";
        $noOfSku = "No of Sku: " . $detail->no_of_qty . ", ";
        $dimensions = json_decode($detail->dimension);
        if (is_array($dimensions)) {
            $dimensions = "Dimension: " . implode(" x ", $dimensions) . ", ";
        } else {
            if ($detail->type < 5) {
                \Log::info("---dimension issue " . $detail->us_customer_order_id);
                ddWithUserId(43, $detail, "dimension issue");
            }
            $dimensions = "";
        }
        $first = $detail->first ? json_decode($detail->first) : [];
        $first = $first ?? [];
        $pasting = $detail->pasting ? json_decode($detail->pasting) : [];
        $pasting = $pasting ?? [];
        $glass = $detail->glass ? json_decode($detail->glass) : [];
        $glass = $glass ?? [];
        $bossing = $detail->bossing ? json_decode($detail->bossing) : [];
        $bossing = $bossing ?? [];
        $barrier_material = $detail->barrier_material ? json_decode($detail->barrier_material) : [];
        $barrier_material = $barrier_material ?? [];
        $extra_finishes = $detail->extra_finishes ? json_decode($detail->extra_finishes) : [];
        $extra_finishes = $extra_finishes ?? [];
        $cut = $detail->cut ? json_decode($detail->cut) : [];
        $cut = $cut ?? [];
        $zipper = $detail->zipper ? [$detail->zipper] : [];
        $tear_notch = $detail->tear_notch == 1 ? ["Tear Notch"] : [];
        $hang_hole = $detail->hanghole == 1 ? ["Hang Hole ($detail->hole)"] : [];
        $finishes = implode(" + ", array_filter(array_merge($first, $pasting, $bossing, $cut, $zipper, $barrier_material, $tear_notch, $glass, $extra_finishes, $hang_hole))) . ", ";

        $turnaround = @$detail->time ? "Turnaround Time: $detail->time, " : "";

        return $material . $noOfSku . $dimensions . $finishes . $turnaround;
    }
}


if (!function_exists('getDxfFile')) {
    function getDxfFile($pdf)
    {
        $product = $pdf->usCustomerOrderImg;
        if ($product) {
            if (@$product->dieline_id) {


                $templateId = @$product->dieline_id;
                //                $domain = "https://sandbox.api.diecuttemplates.com";
                $domain = "https://api.diecuttemplates.com";
                $apiUrl = $domain . "/dieline-templates/$templateId/dielines";
                $authToken = config('sensitive.diecuttemplates.auth_token');
                $format = "dxf";
                $unit = "mm";
                $material = $product->material;
                $dimensionVal = json_decode($pdf->dimension); // assuming it's a JSON string like "["9","6.25","3.563"]"
                $dimensionNames = json_decode($product->dimension_name);
                $modifiedDim = array_combine($dimensionNames, $dimensionVal);
                $change_dim_name = [];
                //                if(Auth::user()->id == 43){
                $change_dim_name = $product->change_dim_name;
                $change_dim_name = $change_dim_name ? json_decode($product->change_dim_name, true) : [];
                //                    dd($modifiedDim,$product,$change_dim_name);
                //                }
                $dimensions = [];
                foreach ($modifiedDim as $key => $dimension) {
                    if (count($change_dim_name) && array_key_exists($key, $change_dim_name)) {
                        $key = $change_dim_name[$key];
                        //                        ddWithUserId(43,$change_dim_name[$key]);
                    }
                    $dimension = round(($dimension * 25.4), 2);
                    $key = strtolower($key);
                    if ($key == "l" || $key == "length") {
                        $dimensions["length"] = $dimension;
                    } elseif ($key == "w" || $key == "width") {
                        $dimensions["width"] = $dimension;
                    } elseif ($key == "h" || $key == "height") {
                        $dimensions["height"] = $dimension;
                    }
                }
                $variables = [
                    "unit" => $unit,
                    "material" => $material,
                ];
                $variables = array_merge($variables, $dimensions);

                $data = [
                    "format" => $format,
                    "variables" => $variables
                ];
                if (Auth::user()->id == 54) {
                    $data["area"] = true;
                }
                $payload = json_encode($data);

                $curl = curl_init();

                curl_setopt_array($curl, array(
                    CURLOPT_URL => $apiUrl,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 300,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => $payload,
                    CURLOPT_HTTPHEADER => array(
                        'Content-Type: application/json',
                        "Authorization: Bearer $authToken"
                    ),
                ));

                $response = curl_exec($curl);
                $response = json_decode($response, true);
                $url = $response['dieline']['url'] ?? null;
                $fileName = 'uploads/dielines/' . uniqid() . '-' . time() . '.dxf';

                if (!@$response['dieline']) {
                    ddWithUserId([43, 54], $response, $payload);
                }
                $pdf->diecuttemplate_dieline_id = $response['dieline']['id'];
                $pdf->diecuttemplate_dieline_template_id = $response['dieline']['dieline_template_id'];
                $pdf->save();


                //                if(auth()->user()->id==54) {
                //
                //                    $ch = curl_init();
                //
                //                    curl_setopt($ch, CURLOPT_URL, $domain . "/dielines/" . $pdf->diecuttemplate_dieline_id . "/nesting-templates");
                //                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                //
                //                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                //                        'Content-Type: application/json',
                //                        "Authorization: Bearer $authToken"
                //                    ]);
                //
                //                    $response = curl_exec($ch);
                //
                //                    curl_close($ch);
                //
                //                    $alltemplatejson=json_decode($response, true);
                //                    $alltemplate=$alltemplatejson['nesting_template_list'] ?? null;
                //
                //                    foreach ($alltemplate['nesting_templates'] as $singletemplate){
                //                        sleep(20);
                //                        $thisurl=$singletemplate['links'][0]['href'] ?? null;
                //                        $domaincomplete=$domain.$thisurl;
                //                        $curl = curl_init();
                //
                //                        curl_setopt_array($curl, array(
                //                            CURLOPT_URL => $domaincomplete,
                //                            CURLOPT_RETURNTRANSFER => true,
                //                            CURLOPT_ENCODING => '',
                //                            CURLOPT_MAXREDIRS => 10,
                //                            CURLOPT_TIMEOUT => 0,
                //                            CURLOPT_FOLLOWLOCATION => true,
                //                            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                //                            CURLOPT_CUSTOMREQUEST => 'POST',
                //                            CURLOPT_POSTFIELDS =>'{
                //  "format": "svg",
                //  "variables": {
                //    "unit": "mm",
                //    "sheet_width": 1000.0,
                //    "sheet_height": 700.0,
                //    "sheet_margin_top": 15.0,
                //    "sheet_margin_bottom": 20.0,
                //    "margin_x": 10,
                //    "margin_y": 20
                //  }
                //}',
                //                            CURLOPT_HTTPHEADER => array(
                //                                'Content-Type: application/json',
                //                                "Authorization: Bearer $authToken"
                //                            ),
                //                        ));
                //
                //                        $response = curl_exec($curl);
                //
                //                        curl_close($curl);
                //
                //
                //
                ////                        dd($singletemplate,$domaincomplete,$response);
                //                    }
                //
                //                }




                $firebase = new FirebaseStorageService;
                if (!$url) {
                    $errorMessage = @$response["errors"][0]["message"] ?? "Dimensions are Incorrect";
                    ddWithUserId([54, 43], $payload, $response, $apiUrl, $errorMessage);
                    return ["status" => "error", "message" => $errorMessage];
                } else {
                    $publicUrl = $firebase->uploadFromUrl($url, $fileName);
                    return ["status" => "success", "url" => $publicUrl];
                }
            }
        }
        return null;
    }
}

if (!function_exists('dctDielineNetAreaCm2')) {
    /**
     * DCT part_list net area → cm² (one carton). Not the nesting bounding box.
     */
    function dctDielineNetAreaCm2($response): float
    {
        if (!is_array($response)) {
            return 0.0;
        }

        $lists = [
            $response['part_list'] ?? null,
            $response['dieline']['part_list'] ?? null,
            $response['partList'] ?? null,
        ];
        $parts = [];
        foreach ($lists as $list) {
            if (!is_array($list)) {
                continue;
            }
            if (!empty($list['parts']) && is_array($list['parts'])) {
                $parts = $list['parts'];
                break;
            }
        }
        if ($parts === [] && isset($response['parts']) && is_array($response['parts'])) {
            $parts = $response['parts'];
        }

        $sumMm2 = 0.0;
        foreach ($parts as $part) {
            if (!is_array($part)) {
                continue;
            }
            $area = $part['area'] ?? null;
            $value = 0.0;
            $unit = 'mm2';
            if (is_array($area)) {
                $value = (float) ($area['value'] ?? 0);
                $unit = strtolower((string) ($area['unit'] ?? 'mm2'));
            } elseif (is_numeric($area)) {
                $value = (float) $area;
            }
            if ($value <= 0) {
                $box = $part['bounding_box'] ?? [];
                $w = (float) ($box['width'] ?? 0);
                $h = (float) ($box['height'] ?? 0);
                if ($w > 0 && $h > 0) {
                    $value = $w * $h;
                    $unit = 'mm2';
                }
            }
            if ($value <= 0) {
                continue;
            }
            if (strpos($unit, 'cm') !== false) {
                $sumMm2 += $value * 100;
            } else {
                $sumMm2 += $value;
            }
        }

        if ($sumMm2 <= 0) {
            $sumMm2 = dctFindAreaValueMm2($response);
        }

        return $sumMm2 > 0 ? round($sumMm2 / 100.0, 3) : 0.0;
    }
}

if (!function_exists('dctFindAreaValueMm2')) {
    function dctFindAreaValueMm2($node): float
    {
        if (!is_array($node)) {
            return 0.0;
        }
        if (isset($node['value'], $node['unit']) && is_numeric($node['value'])) {
            $unit = strtolower((string) $node['unit']);
            $value = (float) $node['value'];
            if (strpos($unit, 'mm') !== false) {
                return $value;
            }
            if (strpos($unit, 'cm') !== false) {
                return $value * 100;
            }
        }
        foreach ($node as $child) {
            if (!is_array($child)) {
                continue;
            }
            $found = dctFindAreaValueMm2($child);
            if ($found > 0) {
                return $found;
            }
        }
        return 0.0;
    }
}

if (!function_exists('getDxfFileForRealtimeUpping')) {
    function getDxfFileForRealtimeUpping($product, $dimensionVal, $areaOnly = false)
    {


        $templateId = @$product->dieline_id;
        $domain = "https://api.diecuttemplates.com";
        $apiUrl = $domain . "/dieline-templates/$templateId/dielines";
        $authToken = config('sensitive.diecuttemplates.auth_token');
        $format = "dxf";
        $unit = "mm";
        $material = $product->material;
        if ($material === null || $material === '') {
            $material = 0.5;
        }
        $dimensionNames = json_decode($product->dimension_name, true);
        if (!is_array($dimensionNames)) {
            $dimensionNames = json_decode($product->dimension_name);
            $dimensionNames = is_array($dimensionNames) ? $dimensionNames : [];
        }
        $dimensionVal = array_values((array) $dimensionVal);
        $modifiedDim = (count($dimensionNames) === count($dimensionVal) && $dimensionNames)
            ? array_combine($dimensionNames, $dimensionVal)
            : [];
        $change_dim_name = [];
        //                if(Auth::user()->id == 43){
        $change_dim_name = $product->change_dim_name;
        $change_dim_name = $change_dim_name ? json_decode($product->change_dim_name, true) : [];
        $dimensions = [];
        foreach ($modifiedDim as $key => $dimension) {
            if (count($change_dim_name) && array_key_exists($key, $change_dim_name)) {
                $key = $change_dim_name[$key];
            }
            $dimension = round(($dimension * 25.4), 2);
            $key = strtolower($key);
            if ($key == "l" || $key == "length") {
                $dimensions["length"] = $dimension;
            } elseif ($key == "w" || $key == "width") {
                $dimensions["width"] = $dimension;
            } elseif ($key == "h" || $key == "height") {
                $dimensions["height"] = $dimension;
            }
        }
        $variables = [
            "unit" => $unit,
            "material" => $material,
        ];
        $variables = array_merge($variables, $dimensions);

        $postDct = function (array $payload) use ($apiUrl, $authToken) {
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $apiUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 300,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    "Authorization: Bearer $authToken"
                ),
            ));
            $response = curl_exec($curl);
            $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);
            $decoded = is_string($response) ? json_decode($response, true) : null;
            return [
                'httpCode' => $httpCode,
                'response' => $decoded,
                'url' => is_array($decoded) ? ($decoded['dieline']['url'] ?? null) : null,
            ];
        };

        if ($areaOnly) {
            $areaResult = $postDct([
                'variables' => $variables,
                'area' => true,
            ]);
            return [
                'status' => dctDielineNetAreaCm2($areaResult['response']) > 0 ? 'success' : 'error',
                'url' => null,
                'dieline_area_cm2' => dctDielineNetAreaCm2($areaResult['response']),
                'part_list' => is_array($areaResult['response']) ? ($areaResult['response']['part_list'] ?? null) : null,
            ];
        }

        $requestDctDieline = function (array $variables) use ($postDct, $format) {
            return $postDct([
                'format' => $format,
                'variables' => $variables,
                'area' => true,
            ]);
        };

        $result = $requestDctDieline($variables);
        $response = $result['response'];
        $httpCode = $result['httpCode'];
        $url = $result['url'];

        if (!$url && is_array($response)) {
            $suggestion = $response['errors'][0]['suggestion']['suggestion'] ?? ($response['errors'][0]['suggestion'] ?? null);
            $names = is_array($suggestion) ? ($suggestion['names'] ?? []) : [];
            if (is_array($suggestion) && ($suggestion['type'] ?? '') === 'swap_values' && count($names) >= 2) {
                $first = strtolower((string) $names[0]);
                $second = strtolower((string) $names[1]);
                if (isset($dimensions[$first], $dimensions[$second])) {
                    $tmp = $dimensions[$first];
                    $dimensions[$first] = $dimensions[$second];
                    $dimensions[$second] = $tmp;
                    $variables = array_merge([
                        'unit' => $unit,
                        'material' => $material,
                    ], $dimensions);
                    $retry = $requestDctDieline($variables);
                    $response = $retry['response'];
                    $httpCode = $retry['httpCode'];
                    $url = $retry['url'];
                }
            }
        }

        if (!$url) {
            $errorMessage = 'Dimensions are incorrect.';
            if (is_array($response)) {
                $errorMessage = $response['errors'][0]['message']
                    ?? $response['message']
                    ?? $errorMessage;
                $suggestion = $response['errors'][0]['suggestion']['suggestion'] ?? ($response['errors'][0]['suggestion'] ?? null);
                if (is_array($suggestion) && ($suggestion['type'] ?? '') === 'swap_values') {
                    $names = $suggestion['names'] ?? [];
                    if (count($names) >= 2) {
                        $errorMessage .= ' Please swap ' . $names[0] . ' and ' . $names[1] . '.';
                    }
                }
            } elseif ($httpCode) {
                $errorMessage = 'Die Cut Templates request failed (HTTP ' . $httpCode . ').';
            }

            return [
                'status' => 'error',
                'message' => $errorMessage,
                'dct_error' => is_array($response) ? $response : null,
            ];
        }

        $fileName = 'uploads/dielines/' . uniqid() . '-' . time() . '.dxf';
        $firebase = new FirebaseStorageService;
        $publicUrl = $firebase->uploadFromUrl($url, $fileName);
        $dielineAreaCm2 = dctDielineNetAreaCm2($response);

        return [
            'status' => 'success',
            'url' => $publicUrl,
            'dieline_id' => $response['dieline']['id'] ?? null,
            'dieline_template_id' => $response['dieline']['dieline_template_id'] ?? $templateId,
            'dieline_area_cm2' => $dielineAreaCm2,
            'part_list' => $response['part_list'] ?? ($response['dieline']['part_list'] ?? null),
        ];
    }
}

if (!function_exists('finishChanged')) {
    function finishChanged($details)
    {
        $processing = 0;
        foreach ($details as $dt) {
            $machineusedold = $dt->machineused;

            $machineused = [];
            $x = 0;
            $usedfinish = $dt->all_finishing->pluck('finishing_id')->toArray();
            $usedfinish = removeValueFromArray($usedfinish, 102);
            $usedfinish = removeValueFromArray($usedfinish, 103);
            $usedfinish = removeValueFromArray($usedfinish, 104);
            $usedfinish = removeValueFromArray($usedfinish, 105);

            $usedboard = $dt->board_id;
            $machines = XmlMachine::where('file_type', 2)->where('status', 1)->get();
            foreach ($machines as $machine) {
                $finish = $machine->location->location_wise_finishing->pluck('finishing_id')->toArray();
                $all_in_machine = true;
                foreach ($usedfinish as $value) {
                    if (!in_array($value, $finish)) {
                        if ($dt->id == 9325) {
                            ddWithUserId(43, "here", $finish, $value);
                        }
                        $all_in_machine = false;
                        break;
                    }
                }
                $checkboard = $machine->location->location_wise_material->where('material_id', $usedboard)->first();

                if (!$checkboard) {
                    $all_in_machine = false;
                }

                if (in_array('22', $usedfinish)) {

                    if ($machine->max_color >= $dt->no_of_color) {
                    } else {
                        $all_in_machine = false;
                    }
                }
                if (in_array('23', $usedfinish)) {
                    if ($machine->max_color >= $dt->no_of_color) {
                    } else {
                        $all_in_machine = false;
                    }
                }
                if ($dt->die_length <= $machine->length && $dt->die_width <= $machine->width) {
                } elseif ($dt->die_width <= $machine->length && $dt->die_length <= $machine->width) {
                } else {
                    $all_in_machine = false;
                }
                // Plastic Mold is never processed on machine 29.
                if ($machine->id == 29 && isPlasticMoldDetail($dt)) {
                    $all_in_machine = false;
                }

                if ($all_in_machine) {
                    $machineused[$x] = $machine->name;
                    $x++;
                }
            }
            if ($machineusedold != json_encode($machineused)) {
                $processing = 1;
            }
        }
        return $processing;
    }
}
if (!function_exists('uvPrintingPrices')) {
    function uvPrintingPrices($details, $no_of_sheet, $pressid)
    {
        $white = 0;
        $cmyk = 0;
        $pantone = 0;
        foreach ($details as $dt) {
            $usedfinish = $dt->all_finishing->pluck('finishing_id')->toArray();
            if (in_array(21, $usedfinish)) {
                $white = 1;
            }
            if (in_array(22, $usedfinish)) {
                $cmyk = 1;
            }
            if (in_array(23, $usedfinish)) {
                $cmyk = 1;
            }
            if (in_array(24, $usedfinish)) {
                if ($pantone < $dt->color) {
                    $pantone = $dt->color;
                }
            }
        }
        $hpprice = \App\UvPrintingPricing::where('press_size_id', $pressid)
            ->where('white', $white)
            ->where('cmyk', $cmyk)
            ->where('panton', $pantone)
            ->where('min_sheets', '<=', $no_of_sheet)
            ->where('max_sheets', '>=', $no_of_sheet)
            ->first();
        if ($hpprice) {
            if ($hpprice->price == null) {
                $price = $hpprice->per_sheet_price * $no_of_sheet;
                $price = $price + ($hpprice->panton_per_extra * $pantone);
            } else {
                $price = $hpprice->price;
            }

            return $price;
        } else {
            return 0;
        }
    }
}
if (!function_exists('uvDripOffPrices')) {
    function uvDripOffPrices($details, $no_of_sheet, $pressid, $noOfSqm)
    {
        $white = 0;
        $dripOff = 0;
        $cmyk = 0;
        $pantone = 0;
        foreach ($details as $dt) {
            $usedfinish = $dt->all_finishing->pluck('finishing_id')->toArray();

            if (in_array(26, $usedfinish)) {
                $dripOff = 1;
            }

            if (in_array(21, $usedfinish)) {
                $white = 1;
            }
            if (in_array(22, $usedfinish)) {
                $cmyk = 1;
            }
            if (in_array(23, $usedfinish)) {
                $cmyk = 1;
            }
            if (in_array(24, $usedfinish)) {
                if ($pantone < $dt->color) {
                    $pantone = $dt->color;
                }
            }
        }
        if ($dripOff) {
            $hpprice = \App\UvDripOffPricing::where('press_size_id', $pressid)
                ->where('white', $white)
                ->where('cmyk', $cmyk)
                ->where('panton', $pantone)
                ->where('min_sheets', '<=', $no_of_sheet)
                ->where('max_sheets', '>=', $no_of_sheet)
                ->first();
            if ($hpprice) {
                $price = $hpprice->price ?? 0;

                $pricePerSheet = $hpprice->per_sheet_price ?? 0;
                $sheetPrice = $no_of_sheet * $pricePerSheet;

                $dripOffChargesPerSqm = $hpprice->drip_off_charge_per_sqm ?? 0;
                $dripOffPrice = $noOfSqm * $dripOffChargesPerSqm;

                $pricePerPantone = $hpprice->pantone_extra ?? 0;
                $pantonePrice = $pricePerPantone * $pantone;

                $startupCost = $hpprice->startup_cost ?? 0;

                return $price + $sheetPrice + $dripOffPrice + $pantonePrice + $startupCost;
            }
        }
        return 0;
    }
}
if (!function_exists('regularOffsetPrintingPrices')) {
    function regularOffsetPrintingPrices($details, $no_of_sheet, $pressid)
    {
        $noOfColors = 0;
        $panton_color = 0;
        foreach ($details as $dt) {
            if ($noOfColors < $dt->no_of_color) {
                $noOfColors = $dt->no_of_color;
            }
            if ($panton_color < $dt->color) {
                $panton_color = $dt->color;
            }
        }
        if (in_array($noOfColors, [1, 4, 5])) {
            $hpprice = \App\RegularOffsetPricing::where('press_size_id', $pressid)
                ->where('min_sheets', '<=', $no_of_sheet)
                ->where('max_sheets', '>=', $no_of_sheet)
                ->first();
            if ($hpprice) {
                $column = "color_" . $noOfColors;
                $price = $hpprice->$column ?? 0;
                return $price + ($hpprice->price_per_color * $panton_color);
            }
        }
        return 0;
    }
}

if (!function_exists('getHidelbergPrices')) {
    function getHidelbergPrices($details, $no_of_sheet, $pressid, $noOfSqm)
    {
        $spotUv = 0;
        $dripOff = 0;
        foreach ($details as $dt) {
            $usedfinish = $dt->all_finishing->pluck('finishing_id')->toArray();

            if (in_array(26, $usedfinish)) {
                $dripOff = 1;
            }

            if (in_array(28, $usedfinish)) {
                $spotUv = 1;
            }
        }
        if ($spotUv == 0 && $dripOff == 0) {
            return regularOffsetPrintingPrices($details, $no_of_sheet, $pressid);
        } else {
            if ($dripOff) {
                return uvDripOffPrices($details, $no_of_sheet, $pressid, $noOfSqm);
            } else {
                return uvPrintingPrices($details, $no_of_sheet, $pressid);
            }
        }
    }
}

if (!function_exists('getReprintOrderId')) {
    function getReprintOrderId($orderId)
    {
        $order = UsCustomerOrder::whereHas("queryDetail")
            ->with("queryDetail:id,reprint_order_id,order_no")
            ->where("id", $orderId)->orderBy("id", "desc")->first();
        if (!$order) {
            return null;
        }
        return @$order->queryDetail->reprint_order_id;

        if ($queryDetail->main->refInvoice) {
            $invoiceDetails = $queryDetail->main->refInvoice->estimate_detail;
            if ($invoiceDetails->count() == 1) {
                $invDetailFound = $invoiceDetails->first();
            } else {
                $invDetailFound = null;
                foreach ($invoiceDetails as $invoiceDetail) {
                    $json = json_decode($invoiceDetail->json, true);
                    if ($json['image'] == $queryDetail->image && $json['board_id'] == $queryDetail->board_id && $json['dimension'] == $queryDetail->dimension) {
                        $invDetailFound = $invoiceDetail;
                        break;
                    }
                }
            }
            if ($invDetailFound) {
                $reprintOrder = DB::table("us_customer_order")->where("order_no", $invDetailFound->order_no)->first();
                return @$reprintOrder->id;
            } else {
                return null;
            }
        } else {
            return null;
        }
    }
}
if (!function_exists('sendFirebasePdfToCliq')) {
    function sendFirebasePdfToCliq($firebaseUrl, $filename = 'invoice.pdf', $comment = 'ðŸ“„ Design Ready', $zohoEmail = null, $accessToken = '')
    {
        $zohoEmail = $zohoEmail ?: IT_MANAGER_EMAIL;
        // Step 1: Download Firebase PDF using cURL
        $tempPath = tempnam(sys_get_temp_dir(), 'firebase_') . '.pdf';
        $fp = fopen($tempPath, 'w+');
        $ch = curl_init($firebaseUrl);
        curl_setopt($ch, CURLOPT_FILE, $fp);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_exec($ch);
        curl_close($ch);
        fclose($fp);

        if (!file_exists($tempPath) || filesize($tempPath) == 0) {
            unlink($tempPath);
            return "âŒ Firebase PDF download failed.";
        }

        // Step 2: Send PDF to Zoho Cliq buddy
        $curl = curl_init();
        $data = [
            'file' => new CURLFile($tempPath, 'application/pdf', $filename),
            'comments' => json_encode([$comment])
        ];

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://cliq.zoho.com/api/v2/buddies/{$zohoEmail}/files",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $data,
            CURLOPT_HTTPHEADER => [
                "Authorization: Zoho-oauthtoken {$accessToken}"
            ]
        ]);

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $err = curl_error($curl);
        curl_close($curl);
        unlink($tempPath);

        if ($err) {
            return "Curl Error: $err";
        } elseif ($httpCode === 204) {
            return "âœ… PDF '{$filename}' sent with comment '{$comment}' to {$zohoEmail}.";
        } else {
            return "âŒ Unexpected response (HTTP $httpCode): $response";
        }
    }
}

if (!function_exists('sibling_prices')) {
    function sibling_prices($order_taking)
    {
        foreach ($order_taking->order_Detail as $singledetail) {
            // Cap + eager-load: previously pulled unbounded rows and N+1'd main on each.
            $siblings = UsCustomerOrderLatestDetails::query()
                ->select('id', 'us_customer_order_id', 'unit_cost1', 'unit_cost2', 'unit_cost3')
                ->with('main:id,ref_order_id')
                ->where('id', '!=', $singledetail->id)
                ->where('dimension', $singledetail->dimension)
                ->where('board_id', $singledetail->board_id)
                ->where('no_of_qty', $singledetail->no_of_qty)
                ->where('sku_qty1', $singledetail->sku_qty1)
                ->where('sku_qty2', $singledetail->sku_qty2)
                ->where('sku_qty3', $singledetail->sku_qty3)
                ->where('area', $singledetail->area)
                ->where('thickness_micro', $singledetail->thickness_micro)
                ->orderByDesc('id')
                ->limit(30)
                ->get();

            $data = [];
            foreach ($siblings as $sibling) {
                $ref = optional($sibling->main)->ref_order_id;
                if ($ref === null) {
                    continue;
                }
                $data[$ref] = [
                    round((float) $sibling->unit_cost1, 3),
                    round((float) $sibling->unit_cost2, 3),
                    round((float) $sibling->unit_cost3, 3),
                ];
            }
            $singledetail->samedata = $data;
        }
    }
}


if (!function_exists('CurlRequest')) {
    function CurlRequest($endPoint, $method, $data, $additionalParams = [])
    {
        $headers = [
            'Content-Type: application/json',
        ];
        foreach ($additionalParams as $param) {
            $headers[] = $param["key"] . ': ' . $param["value"];
        }

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $endPoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => $data,
            CURLOPT_HTTPHEADER => $headers,
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        return $response;
    }
}

if (!function_exists('sendCustomerInOdoo')) {
    function sendCustomerInOdoo($customer)
    {
        if (isDomainLive() && $customer->getConnectionName() != "mysql2" && $customer->odoo_id == null) {

            $states = getOdooStates();
            $data = [
                'name' => $customer->company_name,
                'email' => $customer->email,
                'company_id' => $customer->company->odoo_company_id,
                'country_id' => 233,
                'customer_rank' => 1
            ];
            if (!empty($customer->phone)) {
                $data['phone'] = $customer->phone;
            }
            if (!empty($customer->address)) {
                $data['street'] = $customer->address;
            }
            if (!empty($customer->zipcode)) {
                $data['zip'] = $customer->zipcode;
            }
            if (!empty($customer->city)) {
                $data['city'] = $customer->city;
            }
            if (!empty($customer->state)) {
                if (array_key_exists($customer->state, $states)) {
                    $data['state_id'] = $states[$customer->state];
                }
            }
            // ddWithUserId(43, $data);

            try {
                $odooResPartner = new ResPartnerService();
                if ($customer->odoo_id == null) {
                    $response = $odooResPartner->store($data);
                    if (array_key_exists("result", $response)) {
                        $odoo_id = $response["result"];
                        $customer->odoo_id = $odoo_id;
                        $customer->save();
                    }
                } else {
                    // $response = $odooResPartner->update($customer->odoo_id, $data);
                    // if (array_key_exists("result", $response)) {
                    //     $customer->odoo_id = $response["result"];
                    //     $customer->save();
                    // }
                }
            } catch (\Exception $e) {
            }
        }
    }
}
if (!function_exists('calculateTimeOfDesignerPdfLogs')) {
    function calculateTimeOfDesignerPdfLogs($logs)
    {
        $last = end($logs);
        if ($last == 'start' || $last == 'resume') {
            $logs[date('Y-m-d H:i:s')] = 'complete';
        }
        // if(Auth::user()->id == 43){
        //     dump($logs);
        // }
        $totalSeconds = 0;
        $startTime = null;
        foreach ($logs as $time => $status) {
            if (in_array($status, ['start', 'resume'])) {
                $startTime = strtotime($time);
            } elseif (in_array($status, ['hold', 'complete']) && $startTime) {
                $totalSeconds += strtotime($time) - $startTime;
                $startTime = null;
            }
        }
        // ddWithUserId(43, $totalSeconds);
        return $totalSeconds;
    }
}

if (!function_exists('getOfficeHours')) {
    function getOfficeHours($duration = null)
    {
        $now = now(); // Carbon instance

        switch ($duration) {
            case 'today':
                if ($now->format('H:i') >= '19:00') {
                    // After or at 7 PM â†’ shift starts today
                    $shiftStart = $now->copy()->setTime(19, 0, 0); // today 7 PM
                } else {
                    // Before 7 PM â†’ shift started yesterday
                    $shiftStart = $now->copy()->subDay()->setTime(19, 0, 0); // yesterday 7 PM
                }
                $shiftEnd = $shiftStart->copy()->addDay()->setTime(5, 0, 0);
                break;
            case 'week':
                // Get current week's Monday at 7:00 PM
                $shiftStart = $now->copy()->startOfWeek(Carbon::MONDAY)->setTime(19, 0, 0);
                // Saturday 5:00 AM of the same week
                $shiftEnd = $now->copy()->startOfWeek(Carbon::MONDAY)->addDays(5)->setTime(5, 0, 0);
                break;

            case 'month':
                // Start: 1st of current month at 7 PM
                $shiftStart = $now->copy()->startOfMonth()->setTime(19, 0, 0);
                // End: 1st of next month at 5 AM
                $shiftEnd = $now->copy()->startOfMonth()->addMonth()->setTime(5, 0, 0);
                break;

            default:
                $shiftStart = Carbon::create(2000, 1, 1, 0, 0, 0);
                // End: current time
                $shiftEnd = $now->copy();
                break;
        }
        return [$shiftStart, $shiftEnd];
    }
}

if (!function_exists('getPreviousDayOfficeHours')) {
    function getPreviousDayOfficeHours()
    {
        $now = now(); // Carbon instance

        // Check if it's before 12:00 AM (midnight) or after
        if ($now->format('H:i') < '00:00' || $now->format('H:i') >= '05:00') {
            // Before midnight or after 5 AM - use previous day
            $previousDay = $now->copy()->subDay();
        } else {
            // Between midnight and 5 AM - use 2 days back
            $previousDay = $now->copy()->subDays(2);
        }

        // Check if previous day is Saturday (6) or Sunday (0)
        // If it is, go back to Friday
        if ($previousDay->dayOfWeek == Carbon::SATURDAY) {
            $previousDay = $previousDay->copy()->subDay(); // Go to Friday
        } elseif ($previousDay->dayOfWeek == Carbon::SUNDAY) {
            $previousDay = $previousDay->copy()->subDays(2); // Go to Friday
        }

        // Set office hours: 7 PM to 5 AM next day
        $shiftStart = $previousDay->copy()->setTime(19, 0, 0); // 7 PM
        $shiftEnd = $previousDay->copy()->addDay()->setTime(5, 0, 0); // Next day 5 AM

        return [$shiftStart, $shiftEnd];
    }
}

if (!function_exists('getPreviousOrders')) {
    function getPreviousOrders($customer_id, $product)
    {
        $orders = UsCustomerOrder::whereHas("inv_detail")
            ->where("new_status", 3)
            ->where('image', $product);

        if ($customer_id != 0) {
            $orders = $orders->where('customer_id', $customer_id);
        }

        $orders = $orders->get();
        $order_ref = [];
        foreach ($orders as $key => $order) {
            $order_ref[$key]['id'] = $order->id;
            $order_ref[$key]['order_ref'] = $order->order_ref;
            $order_ref[$key]['query_detail_id'] = @$order->inv_detail->query_detail_id;
        }
        return $order_ref;
    }
}

if (!function_exists('getReprintOrders')) {
    function getReprintOrders($customer_id)
    {
        $orders = UsCustomerOrder::where("new_status", 3);

        if ($customer_id != 0 && $customer_id != null) {
            $orders = $orders->where('customer_id', $customer_id);
        }

        $orders = $orders->select("id", "ref_order_id", "job_date", "invoice_detail_id")->orderBy('id', 'desc')->get();
        $order_ref = [];
        foreach ($orders as $key => $order) {
            $order_ref[$key]['id'] = $order->id;
            $order_ref[$key]['order_ref'] = $order->order_ref;
        }
        return $order_ref;
    }
}
if (!function_exists('colorStyle')) {
    function colorStyle($current, $previous)
    {
        if ($previous && checkUserRoles("admin")) {
            if ($current > $previous) {
                return 'color:green';
            } elseif ($current < $previous) {
                return 'color:red';
            }
        }
        return 'color:black';
    }
}


if (!function_exists('creditChargesInPercent')) {
    function creditChargesInPercent()
    {
        return 3;
    }
}
if (!function_exists('payStatus')) {
    function payStatus($order_taking_id, $view = "prices")
    {
        if (checkUserRoles("it_department")) {
            $forceShow = isset($_REQUEST['show_all_tag']) && (int)$_REQUEST['show_all_tag'] === 1;
            $order_taking = \App\Models\UsCustomerOrderLastest::with("activeInvoice")->find($order_taking_id);
            $invoice = $order_taking->activeInvoice;
            $status = "paid";
            if ($invoice) {
                $received = $invoice->customer_payment_status_detail->sum('amount');
                if ($received) {
                    $forceShow = false;
                    $total = $invoice->total;
                    $remaining = $total - $received;
                    if ($remaining > 2) {
                        $status = "partially-paid";
                    }
                    $classes = $view == "quote" ? "pay-status " : "custom-paid-status ";
                    return "<span class='$classes $status' >" . ucwords(str_replace("-", " ", $status)) . "</span>";
                }
            }
            if ($forceShow) {
                $classes = $view == "quote" ? "pay-status " : "custom-paid-status ";
                return "<span class='{$classes}paid' style='opacity:0.30' data-force-tag='1'>Paid</span>";
            }
        }
        return "";
    }
}
if (!function_exists('quoteTurnaroundTimeLabel')) {
    function quoteTurnaroundTimeLabel($upsServiceId): string
    {
        return (int) $upsServiceId === 5 ? 'Production Time' : 'Turnaround Time';
    }
}
if (!function_exists('getTurnaroundTimesByService')) {
    function getTurnaroundTimesByService(): array
    {
        return \App\TurnaroundTime::query()
            ->orderBy('id')
            ->get()
            ->groupBy('shipment_service_id')
            ->map(fn($items) => $items->pluck('text')->values()->all())
            ->toArray();
    }
}
if (!function_exists('buildTurnaroundTimeOptions')) {
    function buildTurnaroundTimeOptions(
        $serviceId,
        $detailType,
        $currentTime,
        $turnaround_times_by_service,
        $ups_shipment_services
    ): array {
        $service = collect($ups_shipment_services)->firstWhere('id', $serviceId);
        $defaultTime = $service->time ?? '';
        if ((int) $serviceId === 9 && (int) $detailType === 4 && !empty($service->time2)) {
            $defaultTime = $service->time2;
        }

        $tableTimes = $turnaround_times_by_service[$serviceId]
            ?? $turnaround_times_by_service[(string) $serviceId]
            ?? [];

        $options = array_values(array_unique(array_filter(array_merge(
            [$defaultTime],
            (array) $tableTimes,
            [$currentTime]
        ))));

        $selected = $currentTime ?: $defaultTime;

        return compact('options', 'selected');
    }
}
if (!function_exists('getLatestEstimateDetailForQuery')) {
    function getLatestEstimateDetailForQuery($orderId, $queryDetailId)
    {
        if (!$orderId || !$queryDetailId) {
            return null;
        }

        return \App\Models\UsEstimateInvoiceDetails::query()
            ->where('query_detail_id', $queryDetailId)
            ->whereHas('us_estimate_invoice', function ($query) use ($orderId) {
                $query->where('po_num', $orderId)
                    ->where('invoice_type', 0)
                    ->where('status', '!=', 1);
            })
            ->orderByDesc('id')
            ->first();
    }
}
if (!function_exists('generateTagLabelsForQuote')) {
    function generateTagLabelsForQuote($tags)
    {
        if (!checkUserRoles("it_department")) {
            return "";
        }
        if (!is_array($tags)) {
            $tags = json_decode($tags, true) ?? [];
        }

        $tags = DB::table('quote_tags')->whereIn("name", $tags)->pluck("color", "name")->toArray();
        $html = "";
        foreach ($tags as $name => $color) {
            $html .= "<span class='quote-tag-label' style='background-color: {$color};'>{$name}</span> ";
        }
        return $html;
    }
}
if (!function_exists('aluFoilAlert')) {
    function aluFoilAlert($order_taking_id)
    {
        if (checkUserRoles("it_department")) {
            $forceShow = isset($_REQUEST['show_all_tag']) && (int)$_REQUEST['show_all_tag'] === 1;
            $order_taking = \App\Models\UsCustomerOrderLastest::with("order_Detail")->find($order_taking_id);
            $material_ids = $order_taking->order_Detail->pluck("board_id")->toArray();
            $material = DB::table("us_order_materials")->select("product_name")->whereIn("id", $material_ids)->where("alufoil", 1)->first();
            if ($material || $forceShow) {
                return "<span class='custom-paid-status warning'>ALU FOIL</span>";
            }
        }
        return "";
    }
}
if (!function_exists('alertCarrugated')) {
    function alertCarrugated($order_taking_id)
    {
        if (checkUserRoles("it_department")) {
            $forceShow = isset($_REQUEST['show_all_tag']) && (int)$_REQUEST['show_all_tag'] === 1;
            $order_taking = \App\Models\UsCustomerOrderLastest::with("order_Detail")->find($order_taking_id);
            $material_ids = $order_taking->order_Detail->pluck("board_id")->toArray();
            $material1 = DB::table("us_order_materials")->select("product_name")->whereIn("id", $material_ids)->where("carrugated", 1)->first();
            if ($material1 || $forceShow) {
                return "<span class='custom-paid-status warning' style='margin-left: 17%;font-size: 13px;color: darkblue;font-weight: 700'>Carrugated</span>";
            }
        }
        return "";
    }
}

if (!function_exists('alertFoldAble')) {
    function alertFoldAble($queryDetailIds)
    {
        $foldableIds = [221, 294];
        if (checkUserRoles("it_department")) {
            $foldableFound = QueryDetailFinishing::whereIn("query_detail_id", $queryDetailIds)->whereIn("finishing_id", $foldableIds)->first();
            if ($foldableFound) {
                return "<span class='custom-paid-status warning' style='margin-left: 10%;font-size: 13px;color: darkblue;font-weight: 700'>Foldable</span>";
            }
        }
        return "";
    }
}

if (!function_exists('alertFormInsert')) {
    function alertFormInsert($queryDetailIds)
    {
        $formInsertIds = [39, 121];
        if (checkUserRoles("it_department")) {
            $formInsertFound = QueryDetailFinishing::whereIn("query_detail_id", $queryDetailIds)->whereIn("finishing_id", $formInsertIds)->first();
            if ($formInsertFound) {
                return "<span class='custom-paid-status success' style='margin-left: 10%;font-size: 13px;color: darkblue;font-weight: 700'>Form Insert</span>";
            }
        }
        return "";
    }
}
if (!function_exists('alert785mmJb')) {
    function alert785mmJb($pricingusa)
    {
        if (checkUserRoles("it_department")) {
            $forceShow = isset($_REQUEST['show_all_tag']) && (int)$_REQUEST['show_all_tag'] === 1;
            if (@$pricingusa) {
                $check785job = 0;
                foreach ($pricingusa as $singledetail) {
                    if ($singledetail['size_used'][0] == 785) {
                        $check785job = 1;
                    }
                }
                if ($check785job == 1 || $forceShow) {
                    return "<span class='custom-paid-status warning' style='margin-left: 20%;font-size: 27px;color: darkblue;font-weight: 700;margin-top: 3%;'>Web Width 785mm Used</span>";
                }
            }
        }
        return "";
    }
}
if (!function_exists('alertSpout')) {
    function alertSpout($detailIds)
    {
        if (checkUserRoles("it_department")) {
            $forceShow = isset($_REQUEST['show_all_tag']) && (int)$_REQUEST['show_all_tag'] === 1;
            $spoutIds = [16, 239, 295];
            $spotFinishFound = QueryDetailFinishing::whereIn("query_detail_id", $detailIds)->whereIn("finishing_id", $spoutIds)->first();
            if ($spotFinishFound || $forceShow) {
                return "<span class='custom-paid-status' style='margin-left: 60%;font-size: 13px;color: darkblue;font-weight: 700;background:linear-gradient(135deg, rgba(76, 175, 80, 0.3), rgb(140 96 217 / 70%));'>Spout</span>";
            }
        }
        return "";
    }
}

if (!function_exists('alertPMold')) {
    function alertPMold($detailIds)
    {
        if (checkUserRoles("it_department")) {
            $forceShow = isset($_REQUEST['show_all_tag']) && (int)$_REQUEST['show_all_tag'] === 1;
            $embosoingIds = [316];
            $embosoingFound = QueryDetailFinishing::whereIn("query_detail_id", $detailIds)->whereIn("finishing_id", $embosoingIds)->first();
            if ($embosoingFound || $forceShow) {
                return "<span class='custom-paid-status' style='margin-left: 24%;font-size: 13px;color: darkblue;font-weight: 700;background:linear-gradient(135deg, rgba(175, 76, 158, 0.3), rgb(140 96 217 / 70%));'>PMold</span>";
            }
        }
        return "";
    }
}

if (!function_exists('alertEmbosoing')) {
    function alertEmbosoing($detailIds)
    {
        if (checkUserRoles("it_department")) {
            $forceShow = isset($_REQUEST['show_all_tag']) && (int)$_REQUEST['show_all_tag'] === 1;
            $embosoingIds = [48];
            $embosoingFound = QueryDetailFinishing::whereIn("query_detail_id", $detailIds)->whereIn("finishing_id", $embosoingIds)->first();
            if ($embosoingFound || $forceShow) {
                return "<span class='custom-paid-status' style='margin-left: 70%;font-size: 13px;color: darkblue;font-weight: 700;background:linear-gradient(135deg, rgba(175, 76, 158, 0.3), rgb(140 96 217 / 70%));'>Embosoing</span>";
            }
        }
        return "";
    }
}
if (!function_exists('getSerialCopyButton')) {
    function getSerialCopyButton($serial)
    {
        return "<button type='button' class='btn btn-sm copy-serial-btn' data-serial='{$serial}' title='Click to copy serial'>Copy</button><span style='display:none;'>{$serial}</span>";
    }
}
if (!function_exists('finalStatusesForFacility')) {
    function finalStatusesForFacility()
    {
        return [
            ["name" => "In Production", "color" => "black"],
            ["name" => "Packing List Created", "color" => "darkblue"],
            ["name" => "In-Transit", "color" => "orange"],
            ["name" => "Partially Delivered", "color" => "lime"],
            ["name" => "Delivered", "color" => "green"],
        ];
    }
}

if (!function_exists('showColorWingTag')) {
    function showColorWingTag($company_id)
    {
        if ($company_id != 2) return '';
        return '<button class="uiverse-btn"><span class="icon"><img src="' . asset('icons/colorwing-favicon.ico') . '" alt="ColorWing"></span><span class="text">Colorwing</span></button>';
    }
}
if (!function_exists('getUserProfileIcon')) {

    function getUserProfileIcon($user)
    {
        if ($user) {
            $id = @$user->id;
            $completeName = $user->name;
            $color = $user->color ?? "#000000";
            $initials = firstLettersOfString($completeName);
            $circle = "<span class='user-profile' data-number='{$user->whatsapp}'><div class='profile-name-icon' title='{$completeName}' style='background-color: {$color};'>{$initials}</div></span>";
            $name = "<span data-id='{$id}' class='agent-name' style='display:block;text-align:center;width:100%;line-height:1.2;'>{$completeName}</span>";
            return "<div class='user-profile-icon-wrap' style='display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;width:100%;'>{$circle}{$name}</div>";
        } else {
            return "N/A";
        }
    }
}

if (!function_exists('getDeliveryDateFromShipmentService')) {

    function getDeliveryDateFromShipmentService($ups_service_id, $productionDate)
    {
        $shipmentService = UpsShipmentService::find($ups_service_id);
        $shipmentBusinessDays = $shipmentService->days ?? 12;

        $deliveryDate = Carbon::parse($productionDate);
        $daysAdded = 0;
        while ($daysAdded < $shipmentBusinessDays) {
            $deliveryDate->addDay();
            if ($deliveryDate->isWeekday()) {
                $daysAdded++;
            }
        }
        return $deliveryDate->format('Y-m-d');
    }
}

if (!function_exists('generateTextMessageForQuoteDetail')) {


    function generateTextMessageForQuoteDetail($detailId, $priceWithTotal = true, $tier = null)
    {
        try {
            $orderTaking = UsCustomerOrderLastest::whereHas("order_Detail", function ($query) use ($detailId) {
                $query->where("id", $detailId);
            })->first();


            if (!$orderTaking) {
                return "Order not found.";
            }
            $customerName = @$orderTaking->customer->company_name ?? 'N/A';
            $message = "<------------------------------------->\n";
            foreach ($orderTaking->order_Detail as $key => $detail) {
                if ($detail->id == $detailId) {

                    // Generate basic quote information
                    $indexNo = $key + 1;
                    $projectNo = sprintf('%02d', $indexNo);
                    $version = sprintf('%02d', $orderTaking->version);
                    $shortId = "{$orderTaking->ref_order_id}-$projectNo-$version";
                    $product = $detail->usOrderdelImg->img_name ?? 'N/A';
                    $material = $detail->material->product_name ?? 'N/A';
                    $specifications = implode(', ', $detail->all_finishing_name->pluck('name')->toArray());
                    $dimensions = implode(' x ', json_decode($detail->dimension) ?? []);
                    $noOfSku = $detail->no_of_qty ?? 1;

                    // Start building the message
                    $message .= "Quote Summary:\n";
                    $message .= "Short ID: $shortId\n";
                    $message .= "Customer: $customerName\n";
                    $message .= "Product: $product\n";
                    $message .= "Material: $material\n";
                    $message .= "Specifications: $specifications\n";
                    $message .= "Dimensions: $dimensions\n";
                    $message .= "No Of Sku: $noOfSku\n\n";

                    // Get tier information
                    $qtys = [
                        array_sum(json_decode($detail->sku_qty1) ?? []),
                        array_sum(json_decode($detail->sku_qty2) ?? []),
                        array_sum(json_decode($detail->sku_qty3) ?? [])
                    ];

                    $tiers = [];
                    for ($i = 1; $i <= 3; $i++) {
                        $column = "final_unit_price" . $i;
                        $unitPrice = $detail->$column ?? 0;
                        $tiers[$i] = [
                            'qty' => $qtys[$i - 1],
                            'unitPrice' => $unitPrice
                        ];
                    }

                    // Add all tiers information
                    for ($i = 1; $i <= 3; $i++) {
                        if ($tier && $tier != $i) {
                            continue;
                        }
                        $message .= "--- Tier $i ---\n";
                        $message .= "Quantity: " . number_format($tiers[$i]['qty']) . "\n";
                        $message .= "Unit Price: $" . number_format($tiers[$i]['unitPrice'], 3) . "\n";

                        if ($priceWithTotal) {
                            $totalPrice = $tiers[$i]['qty'] * $tiers[$i]['unitPrice'];
                            $message .= "Total Price: $" . number_format($totalPrice, 2) . "\n";
                        }
                        $message .= "\n";
                    }
                    $message .= "Date: " . date('d/m/Y, H:i:s') . "\n";
                }

                // Add date
            }
            $message .= "<------------------------------------->";

            return $message;
        } catch (\Exception $e) {
            return "Error generating quote message: " . $e->getMessage();
        }
    }
}
if (!function_exists('triggerRailwayEvent')) {
    function triggerRailwayEvent($additionalParam = [])
    {
        try {
            // Ensure $additionalParam is an array
            if (!is_array($additionalParam)) {
                $additionalParam = [];
            }

            $domain = @setting('admin.analytics_backend_domain');

            if (empty($domain)) {
                return null; // nothing to do
            }
            // ddWithUserId(43, "Triggering Railway Event", $domain, $additionalParam);

            $url = "https://{$domain}/api/notifications";

            $payload = @json_encode(array_merge([
                'message' => 'Hello World! at ' . date('Y-m-d H:i:s'),
                'title'   => 'Notify',
            ], $additionalParam));

            // If json_encode fails, return early
            if ($payload === false) {
                return null;
            }
            // ddWithUserId(43, "Railway Event", $payload,['url' => $url, 'params' => $additionalParam]);

            // Fallback: attempt cURL in a very-suppressed, short-timeout mode
            //log here when the curl hit
            \Log::info('Railway Event hit:', ['url' => $url, 'payload' => $payload]);
            $ch = @curl_init();
            if ($ch) {
                @curl_setopt_array($ch, [
                    CURLOPT_URL                 => $url,
                    CURLOPT_POST                => true,
                    CURLOPT_POSTFIELDS          => $payload,
                    CURLOPT_HTTPHEADER          => [
                        'Content-Type: application/json',
                        'ngrok-skip-browser-warning: 1',
                    ],
                    CURLOPT_RETURNTRANSFER      => true,
                    CURLOPT_TIMEOUT_MS          => 500,
                    CURLOPT_CONNECTTIMEOUT_MS   => 500,
                    CURLOPT_NOSIGNAL            => true,
                    CURLOPT_FORBID_REUSE        => true,
                    CURLOPT_FRESH_CONNECT       => true,
                    CURLOPT_FAILONERROR         => false,
                    CURLOPT_SSL_VERIFYPEER      => false,
                    CURLOPT_SSL_VERIFYHOST      => 0,
                ]);

                $response = @curl_exec($ch);
                $httpCode = @curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = @curl_error($ch);
                @curl_close($ch);

                if ($curlError) {
                    // ddWithUserId(43, "Railway Event Error (cURL)", $curlError, ['url' => $url, 'params' => $additionalParam]);
                    return null;
                } elseif ($httpCode >= 200 && $httpCode < 300) {
                    // ddWithUserId(43, "Railway Event Success (cURL)", $httpCode, ['url' => $url, 'response' => $response, 'params' => $additionalParam]);
                    return "ok";
                } else {
                    // ddWithUserId(43, "Railway Event Error (HTTP)", $httpCode, ['url' => $url, 'response' => $response, 'params' => $additionalParam]);
                    return null;
                }
            }

            // Both socket and cURL failed
            // ddWithUserId(43, "Railway Event Error", "Failed to initialize cURL and socket connection", ['url' => $url, 'params' => $additionalParam]);
            return null;
        } catch (\Throwable $e) {
            // swallow everything intentionally: notifier is optional and must not break flows
            return null;
        } catch (\Exception $e) {
            // Additional catch for older PHP versions
            return null;
        }
    }
}

if (!function_exists('searchWithRefNo')) {
    function searchWithRefNo($query, $refColumn, $dateColumn, $searchValue)
    {
        return $query->where($refColumn, 'like', '%' . $searchValue . '%')
            ->orWhereRaw(
                "CONCAT(
                    LPAD($refColumn, GREATEST(5, LENGTH($refColumn)), '0'),
                    DATE_FORMAT($dateColumn, '-%Y-%m')
                ) LIKE ?",
                ['%' . $searchValue . '%']
            )
        ;
    }
}


if (!function_exists('logisticInfo')) {
    function logisticInfo()
    {
        return [
            'phone' => '+1 (346) 246-1639', //sir sean phon no
            // 'phone' => '+1 (409) 751-5121', // logistic phone no
            'email' => LOGISTICS_MANAGER_EMAIL,
        ];
    }
}

if (!function_exists('getOrderStatus')) {
    function getOrderStatus($order, $onlyText = false)
    {
        if (!$order) {
            return "";
        }
        $color = $text = '';
        if ($order->is_delivered) {
            $color = '#28a745';
            $text = 'Delivered';
        } else {
            if ($order->ship_status == 2) {
                $color = '#198754';
                $text = 'Complete Shipped';
            } elseif ($order->ship_status == 1) {
                $color = '#fd7e14';
                $text = 'Partially Shipped';
            } else {
                if ($order->new_status == 3) {
                    $color = '#0d6efd';
                    $text = 'Production';
                } elseif ($order->new_status == 0) {
                    if ($order->qc_approve == 2) {
                        $color = '#6610f2';
                        $text = 'QC Approved';
                    } elseif ($order->qc_approve == 1) {
                        $color = '#d97706';
                        $text = 'QC Pending';
                    } elseif ($order->qc_approve == 0) {
                        $color = '#dc3545';
                        $text = 'Design File Pending';
                    }
                } else {
                    $color = '#6c757d';
                    $text = 'Cancelled';
                }
            }
        }
        if ($onlyText) {
            return $text;
        }
        return "<span style='color: {$color};font-weight: bold;'>{$text}</span>";
    }
}

if (!function_exists('bdOperationsBlockedAfterProduction')) {
    /**
     * BD loses write access once a sale rep is assigned and any order
     * for this customer is currently in production (new_status = 3).
     * Reverse or cancel sets new_status back to 0, so access returns
     * when no order is left in production.
     */
    function bdOperationsBlockedAfterProduction($customer): bool
    {
        if (!$customer || !(int) ($customer->bd_id ?? 0)) {
            return false;
        }
        if (!(int) ($customer->sale_representative ?? 0)) {
            return false;
        }

        return \App\Models\UsCustomerOrder::query()
            ->where('customer_id', $customer->id)
            ->where('new_status', 3)
            ->exists();
    }
}

if (!function_exists('bdCanOperateBeforeProduction')) {
    /**
     * BD may create and edit projects, dielines, RFQs, estimates, and invoices
     * until the production lock above applies.
     */
    function bdCanOperateBeforeProduction($customer): bool
    {
        if (!$customer || !(int) ($customer->bd_id ?? 0)) {
            return false;
        }

        return !bdOperationsBlockedAfterProduction($customer);
    }
}

if (!function_exists('hasRecordAccess')) {
    /**
     * Sale rep / record owner / (optional) BD access.
     *
     * @param  mixed  $recordUserId  Record owner (sale_rep / sale_representative_id / user_id)
     * @param  mixed  $recordCustomerUserIdOrCustomer  customers.sale_representative OR Customer model
     * @param  string  $mode  'edit' (default) | 'view'
     *   - sale_representative: view + edit (unchanged)
     *   - bd_id: always view; edit only when customers.bd_edit = 1
     */
    function hasRecordAccess($recordUserId, $recordCustomerUserIdOrCustomer = 0, $mode = 'edit')
    {
        if (checkUserRoles('admin', 'supervisor')) {
            return true;
        }
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        $userIds = $user->children->pluck('id')->toArray();
        $userIds[] = $user->id;

        $customer = null;
        $saleRepId = 0;
        if (is_object($recordCustomerUserIdOrCustomer)) {
            $customer = $recordCustomerUserIdOrCustomer;
            $saleRepId = $customer->sale_representative ?? 0;
        } else {
            $saleRepId = $recordCustomerUserIdOrCustomer;
        }

        if (in_array($recordUserId, $userIds) || in_array($saleRepId, $userIds)) {
            return true;
        }

        if ($customer && !empty($customer->bd_id) && in_array((int) $customer->bd_id, array_map('intval', $userIds), true)) {
            if ($mode === 'view') {
                return true;
            }
            if (bdOperationsBlockedAfterProduction($customer)) {
                return false;
            }
            if (bdCanOperateBeforeProduction($customer)) {
                return true;
            }
            return customerBdEditEnabled($customer);
        }

        return false;
    }
}

if (!function_exists('customerBdEditEnabled')) {
    function customerBdEditEnabled($customer): bool
    {
        if (!$customer || !(int) ($customer->bd_id ?? 0)) {
            return false;
        }

        return app(\App\Services\CustomerBdEditAccessService::class)->isEditEnabled($customer);
    }
}

if (!function_exists('hasRecordViewAccess')) {
    function hasRecordViewAccess($recordUserId, $customer = null)
    {
        return hasRecordAccess($recordUserId, $customer ?? 0, 'view');
    }
}

if (!function_exists('canViewCustomerOrder')) {
    /**
     * Order form / portal view: privileged roles, order sale rep (and sale-head children),
     * or the customer's sale representative / bd_id.
     */
    function canViewCustomerOrder($order): bool
    {
        if (checkUserRoles('admin', 'supervisor', 'accountant', 'order_view')) {
            return true;
        }
        if (!$order || !Auth::user()) {
            return false;
        }

        $customer = $order->customer ?? null;

        return hasRecordViewAccess($order->sale_rep ?? 0, $customer);
    }
}

if (!function_exists('hasRecordEditAccess')) {
    function hasRecordEditAccess($recordUserId, $customer = null)
    {
        return hasRecordAccess($recordUserId, $customer ?? 0, 'edit');
    }
}

if (!function_exists('customerInvoiceProfileIssues')) {
    /**
     * Missing or invalid customer fields that must be fixed before an invoice is created.
     */
    function customerInvoiceProfileIssues($customer): array
    {
        if (!$customer) {
            return ['customer'];
        }

        if($customer->id == 1283){
            return [];
        }
        $issues = [];
        if (customerEmailLooksFake($customer->email ?? '')) {
            $issues[] = 'email';
        }
        if (customerPhoneLooksFake($customer->phone_no ?? '')) {
            $issues[] = 'phone number';
        }

        return $issues;
    }
}

if (!function_exists('customerEmailLooksFake')) {
    function customerEmailLooksFake($email): bool
    {
        $email = strtolower(trim((string) $email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !str_contains($email, '@')) {
            return true;
        }

        [$local, $domain] = explode('@', $email, 2);
        $local = preg_replace('/\+.+$/', '', $local);
        $fakeLocals = [
            'test', 'testing', 'tester', 'fake', 'demo', 'sample', 'asdf', 'abc',
            'none', 'noemail', 'no-email', 'email', 'temp', 'dummy', 'na', 'null',
        ];
        if (in_array($local, $fakeLocals, true) || preg_match('/^test[\d._-]*$/', $local)) {
            return true;
        }

        $fakeDomains = [
            'test.com', 'test.net', 'test.org', 'test.test', 'example.com', 'example.org',
            'example.net', 'mailinator.com', 'yopmail.com', 'fake.com', 'email.com',
        ];

        return in_array($domain, $fakeDomains, true) || str_starts_with($domain, 'test.');
    }
}

if (!function_exists('customerPhoneLooksFake')) {
    /**
     * Detect obviously fake / placeholder phones only.
     * Do not apply strict NANP NPA/NXX rules (area/exchange can't start with 0/1) —
     * real stored numbers like (190) 545-4454 were false-positiving on that.
     */
    function customerPhoneLooksFake($phone): bool
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '') {
            return true;
        }

        // Strip NANP country code when present as an 11-digit 1XXXXXXXXXX value.
        if (strlen($digits) === 11 && $digits[0] === '1') {
            $digits = substr($digits, 1);
        }

        $length = strlen($digits);
        if ($length < 10 || $length > 15) {
            return true;
        }

        // All same digit: 0000000000, 1111111111, ...
        if (preg_match('/^(\d)\1+$/', $digits)) {
            return true;
        }

        // Leading zeros then a trivial sequence, or plain 123456...
        if (preg_match('/^0*123456\d*$/', $digits)) {
            return true;
        }

        // Exact ascending / descending runs only (whole number is the sequence).
        $ascending = '012345678901234567890';
        $descending = '987654321098765432109';
        if (str_contains($ascending, $digits) || str_contains($descending, $digits)) {
            return true;
        }

        // Repeated 2–3 digit blocks across the whole number: 1212121212, 1231231231, ...
        if (preg_match('/^(\d{2,3})\1+$/', $digits)) {
            return true;
        }

        return false;
    }
}

if (!function_exists('customerInvoiceProfileMessage')) {
    function customerInvoiceProfileMessage($customer): ?string
    {
        $issues = customerInvoiceProfileIssues($customer);
        if (!$issues) {
            return null;
        }
        if ($issues === ['customer']) {
            return 'Invoice cannot be created because the customer was not found.';
        }

        return 'Invoice cannot be created until customer information is valid: ' . implode(', ', $issues) . '.';
    }
}

if (!function_exists('getSaleOrBdCustomerIds')) {
    /**
     * Customer ids where user (or children) is sale_representative OR bd_id.
     */
    function getSaleOrBdCustomerIds($userIds = null)
    {
        $user = Auth::user();
        if ($userIds === null) {
            $userIds = $user && $user->relationLoaded('children')
                ? $user->children->pluck('id')->toArray()
                : [];
            if ($user) {
                $userIds[] = $user->id;
            }
        }
        $userIds = array_values(array_unique(array_filter(array_map('intval', (array) $userIds))));
        if (!$userIds) {
            return [];
        }

        $query = DB::table('customers')->where(function ($q) use ($userIds) {
            $q->whereIn('sale_representative', $userIds);
            $q->orWhereIn('bd_id', $userIds);
        });

        return $query->pluck('id')->toArray();
    }
}


if (!function_exists('getOrderPaymentStatus')) {
    function getOrderPaymentStatus($order)
    {
        if (!checkUserRoles('admin', 'accountant', 'logistic', 'sales')) {
            return "";
        }

        $customer = $order->customer ?? null;
        if ($customer && customerHasAccountHold($customer)) {
            return "Account Hold Pending";
        }

        $paymentTermId = $customer->terms ?? null;
        if (!$paymentTermId) {
            return "Payment Terms Not Defined";
        }

        $paymentTerm = resolveCustomerPaymentTerm($customer);

        if (!$paymentTerm) {
            // Fallback for legacy hardcoded IDs if row missing
            $invoiceFallback = resolveOrderInvoice($order);
            $total = optional($invoiceFallback)->total;
            $amountReceived = optional(optional($invoiceFallback)->customer_payment_status_detail)->sum('amount');
            if ($total == 0 || $paymentTermId == 1) {
                return "Payment Appproved";
            }
            if ($amountReceived == 0) {
                return "Payment Pending";
            }
            if ($paymentTermId == 2) {
                return "Payment Appproved";
            }
            if ($paymentTermId == 3) {
                $required = ($total / 100) * 48;
                return $required <= $amountReceived ? "Payment Appproved" : "Payment Pending";
            }
            if ($paymentTermId == 4) {
                return $total <= $amountReceived ? "Payment Appproved" : "Payment Pending";
            }
            if ($paymentTermId == 5) { // COD — production free; 100% checked at shipment
                return "Payment Appproved";
            }
            return "";
        }

        $invoice = resolveOrderInvoice($order);
        $total = $invoice->total ?? 0;
        $amountReceived = optional($invoice->customer_payment_status_detail)->sum('amount');
        return $paymentTerm->evaluatePaymentStatus($total, $amountReceived) ?? "";
    }
}

if (!function_exists('resolveOrderInvoice')) {
    function resolveOrderInvoice($order)
    {
        if (!is_object($order)) {
            return null;
        }
        $invoice = $order->invoice ?? null;
        if ($invoice) {
            return $invoice;
        }
        return optional(optional($order)->inv_detail)->invoice_main;
    }
}

if (!function_exists('resolveInvoicePaymentTerm')) {
    function resolveInvoicePaymentTerm($invoice): ?\App\PaymentTerm
    {
        if (!$invoice) {
            return null;
        }
        $termId = $invoice->payment_term_id ?? null;
        if ($termId) {
            if ($invoice->relationLoaded('paymentTerm') && $invoice->paymentTerm) {
                return $invoice->paymentTerm;
            }
            $term = \App\PaymentTerm::withTrashed()->find($termId);
            if ($term) {
                return $term;
            }
        }
        $customer = $invoice->customer ?? null;
        if (!$customer && !empty($invoice->customer_id)) {
            $customer = \App\Models\Customer::with('paymentTerm')->find($invoice->customer_id);
        }
        return resolveCustomerPaymentTerm($customer);
    }
}

if (!function_exists('resolveOrderPaymentTerm')) {
    function resolveOrderPaymentTerm($order): ?\App\PaymentTerm
    {
        if (!is_object($order)) {
            return null;
        }
        $invoice = resolveOrderInvoice($order);
        if ($invoice) {
            $term = resolveInvoicePaymentTerm($invoice);
            if ($term) {
                return $term;
            }
        }
        return resolveCustomerPaymentTerm($order->customer ?? null);
    }
}

if (!function_exists('stampOrderProductionNotShip')) {
    function stampOrderProductionNotShip($order): void
    {
        if (!$order) {
            return;
        }
        $order->production_not_ship = 1;
        $order->enable_reverse = 0;
        $order->ship_status = 2;
        if (
            \Illuminate\Support\Facades\Schema::hasColumn($order->getTable(), 'production_not_ship_at')
            && empty($order->production_not_ship_at)
        ) {
            $order->production_not_ship_at = now();
        }
        $order->save();
    }
}

if (!function_exists('resolveCustomerPaymentTerm')) {
    function resolveCustomerPaymentTerm($customer): ?\App\PaymentTerm
    {
        if (!$customer) {
            return null;
        }
        if ($customer->relationLoaded('paymentTerm') && $customer->paymentTerm) {
            return $customer->paymentTerm;
        }
        if (!$customer->terms) {
            return null;
        }
        return \App\PaymentTerm::withTrashed()->find($customer->terms);
    }
}

if (!function_exists('orderMeetsProductionPaymentRequirement')) {
    /**
     * Full = 100% before production.
     * Partial = any amount > 0.
     * COD = no payment required for production.
     * Net days = credit allowed only if no overdue invoice (Account Hold).
     * Credit limit exceeded holds production on every term.
     */
    function orderMeetsProductionPaymentRequirement($order): bool
    {
        if (!empty($order->without_payment_status)) {
            return true;
        }
        $customer = $order->customer ?? null;
        $term = resolveOrderPaymentTerm($order);

        if (customerExceedsCreditLimit($customer)) {
            return false;
        }

        // Net / after-delivery terms: production if no overdue invoice (Account Hold)
        if ($term && $term->hasDueDays() && customerHasAccountHold($customer)) {
            return false;
        }

        $invoice = resolveOrderInvoice($order);
        if (!$invoice) {
            return false;
        }

        $verificationStatuses = $invoice->customer_payment_status_detail->map(function ($payment) {
            return @$payment->paymentHead->is_verified ?? false;
        })->unique();
        $verified = $verificationStatuses->count() == 1 && $verificationStatuses->first() == true;



        $total = (float) $invoice->total;
        $paid = (float) optional($invoice->customer_payment_status_detail)->sum('amount');
        if ($total <= 0) {
            return true;
        }
        if (!$term) {
            // Legacy ID fallback
            $id = (int) ($customer->terms ?? 0);
            if ($id === 1) {
                return true;
            }
            if ($id === 4) {
                return $paid + 0.009 >= $total;
            }
            if ($id === 5) { // COD — no payment for production
                return true;
            }
            if ($id === 3) {
                return $paid + 0.009 >= ($total * 0.48);
            }
            if ($id === 2) {
                return $paid > 0;
            }
            return false;
        }
        return $term->evaluatePaymentStatus($total, $paid) === 'Payment Appproved';
    }
}

if (!function_exists('orderMeetsShipmentPaymentRequirement')) {
    /**
     * Full + COD + Partial = 100% before shipment tag.
     */
    function orderMeetsShipmentPaymentRequirement($order, $total = null, $amountReceived = null, $paymentTermId = null): bool
    {
        if (is_object($order) && !empty($order->without_payment_status)) {
            return true;
        }

        $customer = is_object($order) ? ($order->customer ?? null) : null;
        $term = is_object($order) ? resolveOrderPaymentTerm($order) : resolveCustomerPaymentTerm($customer);
        if (!$term && $paymentTermId) {
            $term = \App\PaymentTerm::withTrashed()->find($paymentTermId);
        }

        if ($total === null || $amountReceived === null) {
            $invoice = resolveOrderInvoice($order);
            if ($invoice) {
                $total = (float) $invoice->total;
                $amountReceived = (float) optional($invoice->customer_payment_status_detail)->sum('amount');
            } else {
                $total = (float) ($total ?? 0);
                $amountReceived = (float) ($amountReceived ?? 0);
            }
        }

        $total = (float) $total;
        $amountReceived = (float) $amountReceived;
        if ($total <= 0) {
            return true;
        }
        // ddWithUserId(43,$term);

        if ($term) {
            return $term->evaluateShipmentPaymentStatus($total, $amountReceived) === 'Payment Appproved';
        }

        $id = (int) ($paymentTermId ?? ($customer->terms ?? 0));
        if ($id === 1) {
            return true;
        }
        // Full (4) + COD (5) + Partial (2): need full amount before shipment tag
        if (in_array($id, [2, 4, 5], true)) {
            return $amountReceived + 0.009 >= $total;
        }
        return ((int) (is_object($order) ? ($order->payment_status ?? 0) : 0) === 2);
    }
}

if (!function_exists('getCustomerPaymentTermDueDays')) {
    /**
     * Credit days from customer's payment term (e.g. 15/30/45/60).
     */
    function getCustomerPaymentTermDueDays($customer): ?int
    {
        if (!$customer) {
            return null;
        }

        $term = $customer->relationLoaded('paymentTerm')
            ? $customer->paymentTerm
            : ($customer->paymentTerm ?? \App\PaymentTerm::withTrashed()->find($customer->terms ?? null));

        if (!$term || !$term->hasDueDays()) {
            return null;
        }

        if ($term->due_days !== null && (int) $term->due_days > 0) {
            return (int) $term->due_days;
        }

        return $term->afterShipCreditDays() ?? $term->deliverDays();
    }
}

if (!function_exists('getAccountHoldDueDays')) {
    /**
     * Days used for Account Hold clock from packing list / ship date.
     */
    function getAccountHoldDueDays($customer): ?int
    {
        if (!$customer) {
            return null;
        }

        $term = resolveCustomerPaymentTerm($customer);
        if (!$term) {
            return null;
        }

        return $term->afterShipCreditDays();
    }
}

if (!function_exists('invoiceIdsHaveUnpaidBalance')) {
    function invoiceIdsHaveUnpaidBalance($invoiceIds): bool
    {
        foreach ($invoiceIds as $invoiceId) {
            $total = (float) DB::table('invoices')->where('id', $invoiceId)->value('total');
            $paid = (float) DB::table('us_customer_account_payment_status_detail')
                ->where('invoice_id', $invoiceId)
                ->whereNull('deleted_at')
                ->sum('amount');
            if (($total - $paid) > 0.009) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('customerUnpaidInvoiceBaseQuery')) {
    function customerUnpaidInvoiceBaseQuery(int $customerId)
    {
        return DB::table('invoices')
            ->join('invoice_details', 'invoice_details.invoice_id', '=', 'invoices.id')
            ->join('us_customer_order', 'us_customer_order.invoice_detail_id', '=', 'invoice_details.id')
            ->where('invoices.customer_id', $customerId)
            ->where('invoices.total', '>', 0)
            ->where(function ($q) {
                $q->whereNull('invoices.payment_status')
                    ->orWhere('invoices.payment_status', '!=', 2);
            })
            ->where(function ($q) {
                $q->whereNull('invoices.delete_status')
                    ->orWhere('invoices.delete_status', 0);
            })
            ->whereNull('invoices.deleted_at');
    }
}

if (!function_exists('getCustomerOpenBalance')) {
    function getCustomerOpenBalance($customer): float
    {
        $customerId = is_object($customer) ? (int) $customer->id : (int) $customer;
        if ($customerId <= 0) {
            return 0.0;
        }

        static $cache = [];
        if (array_key_exists($customerId, $cache)) {
            return $cache[$customerId];
        }

        $invoiceIds = customerUnpaidInvoiceBaseQuery($customerId)->distinct()->pluck('invoices.id');
        $open = 0.0;
        foreach ($invoiceIds as $invoiceId) {
            $total = (float) DB::table('invoices')->where('id', $invoiceId)->value('total');
            $paid = (float) DB::table('us_customer_account_payment_status_detail')
                ->where('invoice_id', $invoiceId)
                ->whereNull('deleted_at')
                ->sum('amount');
            $remaining = $total - $paid;
            if ($remaining > 0.009) {
                $open += $remaining;
            }
        }

        return $cache[$customerId] = $open;
    }
}

if (!function_exists('getCustomerCreditLimit')) {
    /**
     * Per-customer cap (0–300000). Null = no cap.
     */
    function getCustomerCreditLimit($customer): ?float
    {
        if (!$customer) {
            return null;
        }

        if (!is_object($customer) || !isset($customer->id)) {
            $customerId = is_object($customer) ? (int) ($customer->id ?? 0) : (int) $customer;
            $customer = \App\Models\Customer::find($customerId);
        }

        if (!$customer || $customer->credit_limit === null || $customer->credit_limit === '') {
            return null;
        }

        $floor = \App\PaymentTerm::CREDIT_LIMIT_FLOOR;
        $ceiling = \App\PaymentTerm::CREDIT_LIMIT_CEILING;

        return min((float) $ceiling, max((float) $floor, (float) $customer->credit_limit));
    }
}

if (!function_exists('customerExceedsCreditLimit')) {
    function customerExceedsCreditLimit($customer): bool
    {
        if (!$customer) {
            return false;
        }

        $max = getCustomerCreditLimit($customer);
        if ($max === null) {
            return false;
        }

        return getCustomerOpenBalance($customer) > ((float) $max + 0.009);
    }
}

if (!function_exists('customerHasAccountHold')) {
    /**
     * Account Hold: unpaid invoice past after-ship / after-delivered days,
     * or open balance above the customer's credit limit.
     */
    function customerHasAccountHold($customer): bool
    {
        if (!$customer) {
            return false;
        }

        $customerId = is_object($customer) ? (int) $customer->id : (int) $customer;
        if ($customerId <= 0) {
            return false;
        }

        if (!is_object($customer) || !isset($customer->terms)) {
            $customer = \App\Models\Customer::with('paymentTerm')->find($customerId);
        }

        if (customerExceedsCreditLimit($customer)) {
            return true;
        }

        $term = resolveCustomerPaymentTerm($customer);
        $shipDays = $term ? $term->afterShipCreditDays() : getAccountHoldDueDays($customer);
        $deliverDays = ($term && $term->usesAfterDeliveredClock()) ? $term->deliverDays() : null;

        if ($shipDays === null && $deliverDays === null) {
            return false;
        }

        static $cache = [];
        $cacheKey = $customerId . ':ah:' . ($shipDays ?? 'n') . ':' . ($deliverDays ?? 'n');
        if (array_key_exists($cacheKey, $cache)) {
            return $cache[$cacheKey];
        }

        $overdueInvoiceIds = collect();

        if ($shipDays !== null) {
            $overdueInvoiceIds = $overdueInvoiceIds->merge(
                customerUnpaidInvoiceBaseQuery($customerId)
                    ->join('us_order_packing_list_orders', 'us_order_packing_list_orders.order_id', '=', 'us_customer_order.id')
                    ->join('us_order_packing_lists', 'us_order_packing_lists.id', '=', 'us_order_packing_list_orders.packing_list_id')
                    ->whereNull('us_order_packing_lists.deleted_at')
                    ->whereNotNull('us_order_packing_lists.date')
                    ->whereRaw('DATE_ADD(us_order_packing_lists.date, INTERVAL ? DAY) < CURDATE()', [$shipDays])
                    ->distinct()
                    ->pluck('invoices.id')
            );
        }

        if ($deliverDays !== null && Schema::hasTable('us_shipment_tracking')) {
            $overdueInvoiceIds = $overdueInvoiceIds->merge(
                customerUnpaidInvoiceBaseQuery($customerId)
                    ->join('us_order_packing_list_orders', 'us_order_packing_list_orders.order_id', '=', 'us_customer_order.id')
                    ->join('us_order_packing_lists', 'us_order_packing_lists.id', '=', 'us_order_packing_list_orders.packing_list_id')
                    ->tap(fn($q) => applyShipmentTrackingPackingJoin($q, 'us_order_packing_lists.id', 'us_shipment_tracking', 'inner'))
                    ->whereNull('us_order_packing_lists.deleted_at')
                    ->whereNotNull('us_shipment_tracking.delivery_date')
                    ->whereRaw('DATE_ADD(DATE(us_shipment_tracking.delivery_date), INTERVAL ? DAY) < CURDATE()', [$deliverDays])
                    ->distinct()
                    ->pluck('invoices.id')
            );
        }

        $overdueInvoiceIds = $overdueInvoiceIds->unique()->filter()->values();
        if ($overdueInvoiceIds->isEmpty()) {
            return $cache[$cacheKey] = false;
        }

        return $cache[$cacheKey] = invoiceIdsHaveUnpaidBalance($overdueInvoiceIds);
    }
}

if (!function_exists('customerHasPaymentTermOverdueHold')) {
    /** @deprecated Use customerHasAccountHold() */
    function customerHasPaymentTermOverdueHold($customer): bool
    {
        return customerHasAccountHold($customer);
    }
}

if (!function_exists('randomColorForTag')) {
    function randomColorForTag()
    {
        $usedColord = DB::table('quote_tags')->pluck('color')->toArray();
        $tags = [
            "#FF5733", // Bright Red-Orange
            "#28A745", // Fresh Green
            "#007BFF", // Pure Blue
            "#FFC107", // Golden Yellow
            "#6610F2", // Purple
            "#E83E8C", // Hot Pink
            "#20C997", // Aqua Green
            "#FD7E14", // Vivid Orange
            "#17A2B8", // Teal / Cyan
            "#C70039", // Deep Red
            "#900C3F", // Berry / Maroon
            "#0D6EFD", // Royal Blue
            "#198754", // Emerald Green
            "#F9A602", // Amber
            "#FF6F61", // Soft Coral
            "#8E44AD", // Rich Violet
            "#2ECC71", // Light Green
            "#3498DB", // Sky Blue
            "#E74C3C", // Tomato Red
            "#F39C12", // Orange-Yellow
        ];
        // remove used colors from tags
        $tags = array_diff($tags, $usedColord);
        return $tags[array_rand($tags)];
    }
}
if (!function_exists('getThirdPartyTagName')) {
    function getThirdPartyTagName()
    {
        return "Send to Third Party";
    }
}

if (!function_exists('getQuoteChangeRequestTagName')) {
    function getQuoteChangeRequestTagName()
    {
        return 'Quote Change Request';
    }
}

if (!function_exists('ensureQuoteChangeRequestTag')) {
    function ensureQuoteChangeRequestTag()
    {
        $name = getQuoteChangeRequestTagName();
        $tag = \App\QuoteTag::where('name', $name)->first();
        if (!$tag) {
            $tag = new \App\QuoteTag();
            $tag->name = $name;
            $tag->color = '#e67e22';
            $tag->save();
        }
        return $tag;
    }
}

if (!function_exists('sendQueryToThirdParty')) {
    function sendQueryToThirdParty($query)
    {
        // ddWithUserId(43, "sendQueryToThirdParty", $query);
        if (!$query) {
            return [
                'status' => 'error',
                'message' => 'Query not found'
            ];
        }
        $tags = json_decode($query->tag_names);
        if (!$tags) {
            $tags = [];
        }
        $tags[] = getThirdPartyTagName();
        $tags = json_encode(array_values(array_unique($tags)));

        //send to Cliq and Zoho
        $cliqMessage = "Query: " . $query->order_ref . "\n Pending for Prices\n Please check the query and provide the prices";
        $link = "\n " . url("admin/us-customer-order-latests/$query->id/other-prices");
        $cliqMessage .= $link;
        $email = "mark@print247.us";
        zohoCliqSendTextMessage($email, $cliqMessage);
        return [
            'status' => 'success',
            'message' => "Query sent to third party successfully",
            'tags' => $tags
        ];
    }
}

if (!function_exists('addTagToQuote')) {
    function addTagToQuote($query, $tagNames)
    {
        $tagNames = is_array($tagNames) ? $tagNames : [$tagNames];
        if ($query) {
            $tags = json_decode($query->tag_names);
            if (!$tags) {
                $tags = [];
            }
            $tags = array_merge($tags, $tagNames);
            if (count($tags) > 0) {
                $query->tag_names = json_encode(array_values(array_unique($tags)));
            } else {
                $query->tag_names = null;
            }
        }
    }
}

if (!function_exists('removeTagFromQuote')) {
    function removeTagFromQuote($query, $tagNames)
    {
        $tagNames = is_array($tagNames) ? $tagNames : [$tagNames];
        if (!$query) {
            return;
        }
        $tags = json_decode($query->tag_names);
        if (!$tags || !is_array($tags)) {
            return;
        }
        $tags = array_values(array_diff($tags, $tagNames));
        $query->tag_names = count($tags) > 0 ? json_encode($tags) : null;
    }
}

if (!function_exists('sendQueryForGravureChecking')) {
    function sendQueryForGravureChecking($query)
    {
        if (!$query) {
            return [
                'status' => 'error',
                'message' => 'Query not found'
            ];
        }
        $tags = json_decode($query->tag_names);
        if (!$tags) {
            $tags = [];
        }
        $tags[] = "Send for Gravure Checking";
        $tags = json_encode(array_values(array_unique($tags)));

        //send to Cliq and Zoho
        $cliqMessage = "Query: " . $query->order_ref . "\n Pending for Gravure Checking\n Please check the query.";
        $link = "\n " . url("admin/us-customer-order-latests/$query->id/gravure-checking");
        $cliqMessage .= $link;
        $email = "aceeli.design@print247.us";
        zohoCliqSendTextMessage($email, $cliqMessage);
        return [
            'status' => 'success',
            'tags' => $tags
        ];
    }
}
if (!function_exists('getFastIp')) {
    function getFastIp($justIp = false)
    {
        $fastIp = DB::table("imp_urls")->orderBy("sort_order", "asc")->first();
        if ($justIp) {
            return $fastIp->name ?? "";
        }
        return response()->json(["status" => "success", "ip" => $fastIp->name ?? ""]);
    }
}


if (!function_exists('getPendingApprovalsCount')) {
    function getPendingApprovalsCount()
    {
        $user = Auth::user();
        $userIds = [];
        if (checkUserRoles('sale-head')) {
            $userIds = DB::table('user_users')->where('parent_id', $user->id)->pluck('child_id')->toArray();
        }
        $userIds[] = $user->id;

        $query = DB::table('pending_approvals')->where("status", 0);
        // Get user roles for filtering
        $userRoles = getUserRoles();
        if (!in_array("admin", $userRoles)) {
            $isSaleHead = checkUserRoles("sale-head");
            $isSales = checkUserRoles("sales");
            $isOnlySales = $isSales && !$isSaleHead;

            if ($isSales) {
                $query = $query->where(function ($q) use ($userIds, $user) {
                    $q->whereIn("user_id", $userIds);
                    $q->orWhere('approver_user_id', $user->id);
                });
            }
            if (!$isOnlySales) {
                $query = $query->where("it_approval", 0)->where(function ($query) use ($userRoles, $user) {
                    foreach ($userRoles as $role) {
                        $query->orWhere("approval_roles", "like", "%{$role}%");
                    }
                    $query->orWhere(function ($reprintQuery) use ($user) {
                        $reprintQuery->where('is_reprint_approval', 1)
                            ->where('approver_user_id', $user->id);
                    });
                });
            }
        }
        return $query->count();
    }
}

if (!function_exists('getModuleWiseUserHeadEmail')) {
    function getModuleWiseUserHeadEmail($model)
    {
        if ((int) ($model->is_reprint_approval ?? 0) === 1 && !empty($model->approver_user_id)) {
            $approverEmail = DB::table('users')->where('id', $model->approver_user_id)->value('email');
            if ($approverEmail) {
                return $approverEmail;
            }
        }

        $approvalSequence = json_decode($model->approval_sequence);
        $role = $approvalSequence[$model->current_step] ?? null;
        if ($role == "approve-sale-request") {
            $user = $model->user ?: Auth::user();
            if ($user && $user->roles->where('name', 'e_com_user')->first()) {
                return ECOM_SALES_SUPERVISOR_EMAIL;
            } else {
                return SALES_SUPERVISOR_EMAIL;
            }
        } else if (str_contains(strtolower($role), 'account')) {
            return "accounts@print247.us";
        } else if ($role == "approve-china-address-change" || $role == "approve-usa-address-change" || str_contains(strtolower($role), 'logistic')) {
            return LOGISTICS_MANAGER_EMAIL;
        } else if ($role == "it_department") {
            return "elijames.it@print247.us";
        } else if ($role == "it_manager") {
            return IT_MANAGER_EMAIL;
        } else if ($role == "design-manager") {
            return DESIGN_MANAGER_EMAIL;
        } else if ($role == "supervisor") {
            return SALES_SUPERVISOR_EMAIL;
        } else if ($role == "ecom-sales-supervisor") {
            return ECOM_SALES_SUPERVISOR_EMAIL;
        }
        return null;
    }
}

if (!function_exists('getUserDepartment')) {
    /**
     * Map user roles to department names
     *
     * @return string|null
     */
    function getUserDepartment()
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        $userRoles = getUserRoles();

        // Map roles to departments (priority order)
        if (in_array('it_department', $userRoles)) {
            return 'IT';
        }
        if (in_array('sales', $userRoles) || in_array('active_agents', $userRoles) || in_array('sale-head', $userRoles) || in_array('usa-sale-agent', $userRoles)) {
            return 'Sales';
        }
        if (in_array('Designer', $userRoles) || in_array('dieline', $userRoles)) {
            return 'Design';
        }
        if (in_array('accountant', $userRoles)) {
            return 'Accounts';
        }
        if (in_array('logistic', $userRoles) || in_array('logistics', $userRoles)) {
            return 'Logistics';
        }
        if (in_array('admin', $userRoles)) {
            return 'CEO';
        }

        return null;
    }
}

if (!function_exists('getMotivationalQuoteForUser')) {
    /**
     * Get motivational quote for the authenticated user based on time
     *
     * @param string $quoteType (morning|afternoon)
     * @return \App\Models\MotivationalQuote|null
     */
    function getMotivationalQuoteForUser($quoteType = 'morning')
    {
        $department = getUserDepartment();
        if (!$department) {
            return null;
        }

        return \App\Models\MotivationalQuote::getTodayQuote($department, $quoteType);
    }
}

if (!function_exists('paymentHeadRefsForInvoice')) {
    function paymentHeadRefsForInvoice($invoiceId): array
    {
        $headIds = \App\Models\UsCustomerAccountPaymentStatusDetail::withTrashed()
            ->where('invoice_id', $invoiceId)
            ->whereNotNull('payment_head_id')
            ->pluck('payment_head_id')
            ->unique()
            ->filter()
            ->values();

        if ($headIds->isEmpty()) {
            return [];
        }

        return \App\InvoicePaymentHead::withTrashed()
            ->whereIn('id', $headIds)
            ->orderBy('id')
            ->get()
            ->mapWithKeys(function ($head) {
                $ref = $head->payment_ref ?: sprintf('%04d', $head->id);

                return [$head->id => $ref];
            })
            ->all();
    }
}

if (!function_exists('handleCliqMessageForPendingApproval')) {
    function handleCliqMessageForPendingApproval($model)
    {
        $module = @modulesForApprovals()[$model->module];
        $refOnly = explode(" - ", $model->module_ref_no)[0];
        $moduleText = $module ? $module["name"] . ": " : '';
        $moduleText .= $refOnly;
        if ($model->status_name) {
            $status = "Status: " . $model->status_name;
            $moduleText .= "\n" . $status;
        }
        $approvedBy = json_decode($model->approved_by) ?? [];
        $userNamesArr = DB::table('users')->whereIn('id', $approvedBy)->pluck('name')->toArray();
        $userNames = implode(', ', $userNamesArr);
        $user = $model->user ?: Auth::user();
        $userEmail = $user?->email;
        $message = $email = null;
        if ($model->status == 2) {
            $message = "✅ Request Approved\n$moduleText\nApproved By: " . $userNames;
            $email = $userEmail;
        } elseif ($model->status == 1) {
            $additionalApprovalStatus = "";
            if (count(array_unique($approvedBy)) > 1) {
                $userNames = array_pop($userNamesArr);
                $approvedNames = implode(', ', $userNamesArr);
                $additionalApprovalStatus = "\nApproved By: " . $approvedNames;
            }
            $rejectedBy = "$additionalApprovalStatus\nRejected By: " . $userNames;
            $message = "❌ Request Rejected\n$moduleText" . $rejectedBy;
            $email = $userEmail;
        } elseif ($model->status == 0) {
            $newTxt = "";
            if (!$approvedBy) {
                $newTxt = " New";
            } else {
                $message = "📤 Request Forwarded \n$moduleText\nApproved By: " . $userNames;
                if ($model->module == "invoice") {
                    $message .= "\nForward to:  Accounts Dept.";
                    $headRefs = paymentHeadRefsForInvoice($model->module_id);
                    if ($headRefs) {
                        $message .= "\nPayment heads: " . implode(', ', array_values($headRefs));
                    }
                }
                $email = $userEmail;
                zohoCliqSendTextMessage($email, $message);
                sleep(1);
            }

            $message = "📥$newTxt Request Received\n$moduleText\nRequested By: " . ($user?->name ?? 'Unknown');
            $email = getModuleWiseUserHeadEmail($model);
        }
        if (@$message && @$email) {
            if ($email == "elijames.it@print247.us") {
                zohoCliqSendTextMessageInChannel(env("IT_ACKNOWLEDGEMENT_CHANNEL_ID"), $message);
            } else {
                zohoCliqSendTextMessage($email, $message);
            }
        }
    }
}
if (!function_exists('getCountryFromMachineName')) {
    function getCountryFromMachineName($machineName)
    {
        $machineName = (string) $machineName;
        if (stripos($machineName, 'ColorWing') !== false) {
            return 'usa';
        }
        if (strpos($machineName, 'PK') !== false || strpos($machineName, 'SM') !== false) {
            return 'china';
        } elseif (strpos($machineName, 'US') !== false) {
            return 'usa';
        } else {
            return null;
        }
    }
}

if (!function_exists('tagUsersInClqMessage')) {
    function tagUsersInClqMessage($userIds, $message)
    {
        if (!is_array($userIds)) {
            $userIds = [$userIds];
        }
        $users = DB::table('users')
            ->join('cliq_users', 'users.id', '=', 'cliq_users.user_id')
            ->whereIn('users.id', $userIds)
            ->select('users.id', 'cliq_users.zuid')
            ->get();
        $message = $message . "\n";
        $tags = [];
        foreach ($users as $user) {
            $tags[] = "{@{$user->zuid}}";
        }
        $message = $message . implode(' ', $tags);
        return $message;
    }
}
if (!function_exists('ignoreIdsForTesting')) {
    function ignoreIdsForTesting()
    {
        return [13855, 16724, 17021, 17076, 17275, 17281, 17288, 17385, 17419, 17424, 17454, 17458, 17486, 17493, 17524, 17599, 17615, 17661, 17675, 17681, 17684, 17691, 17696, 17706, 17753, 17765, 17777, 17832, 17839, 17855, 17865, 17880, 17892, 17902, 17934, 17956, 17982, 18023, 18044, 18045, 18056, 18072, 18075, 18078, 18093, 18099, 18106, 18115, 18119, 18122, 18126, 18147, 18151, 18157, 18159, 18171, 18174, 18177, 18178, 18207, 13867, 18221, 18222, 18231, 18233, 18244, 18255, 18272, 18276, 18311, 18313, 18351, 18358, 18362, 18366, 18396, 18417, 18438, 18473, 18507, 18539];
    }
}
if (!function_exists('assignMachineSingleDetail')) {
    function assignMachineSingleDetail($detail)
    {
        $dt = $detail;
        $machineused = [];
        $x = 0;
        $usedfinish = $dt->all_finishing->pluck('finishing_id')->toArray();
        $usedfinish = removeValueFromArrayNew($usedfinish, 102);
        $usedfinish = removeValueFromArrayNew($usedfinish, 103);
        $usedfinish = removeValueFromArrayNew($usedfinish, 104);
        $usedfinish = removeValueFromArrayNew($usedfinish, 105);

        $usedboard = $dt->board_id;
        $machines = XmlMachine::where('file_type', 2)->where('status', 1)->get();
        foreach ($machines as $machine) {
            $finish = $machine->location->location_wise_finishing->pluck('finishing_id')->toArray();
            $all_in_machine = true;
            foreach ($usedfinish as $value) {
                if (!in_array($value, $finish)) {
                    // if ($dt->id == 11034) {
                    // ddWithUserId(43, "here", $finish, $value);
                    // }
                    $all_in_machine = false;
                    break;
                }
            }
            $checkboard = $machine->location->location_wise_material->where('material_id', $usedboard)->first();

            if (!$checkboard) {
                $all_in_machine = false;
            }

            if (in_array('22', $usedfinish)) {

                if ($machine->max_color >= $dt->no_of_color) {
                } else {
                    $all_in_machine = false;
                }
            }

            if (in_array('23', $usedfinish)) {
                if ($machine->max_color >= $dt->no_of_color) {
                } else {
                    $all_in_machine = false;
                }
            }
            //dd($dt->die_length, $dt->die_width,$machine->length,$machine->width);
            if ($dt->die_length <= $machine->length && $dt->die_width <= $machine->width) {
            } elseif ($dt->die_width <= $machine->length && $dt->die_length <= $machine->width) {
            } else {
                $all_in_machine = false;
            }

            if ($machine->id == 23 && in_array(28, $usedfinish)) {
                $all_in_machine = false;
            }
            if ($machine->id == 18 && !in_array(28, $usedfinish)) {
                $all_in_machine = false;
            }
            // Plastic Mold is never processed on machine 29.
            if ($machine->id == 29 && isPlasticMoldDetail($dt)) {
                $all_in_machine = false;
            }


            if ($all_in_machine) {

                $machineused[$x] = $machine->name;
                $x++;
            }
        }

        $machine_used = $machineused;
        return $machine_used;
    }
}
if (!function_exists('explainNoMachinePlan')) {
    /**
     * Human readable reason why assignMachineSingleDetail() returned no machine.
     * Mirrors the checks in assignMachineSingleDetail().
     */
    function explainNoMachinePlan($detail): string
    {
        $usedfinish = $detail->all_finishing->pluck('finishing_id')->toArray();
        foreach ([102, 103, 104, 105] as $skip) {
            $usedfinish = removeValueFromArrayNew($usedfinish, $skip);
        }
        $usedboard = $detail->board_id;
        $isPlasticMold = isPlasticMoldDetail($detail);

        $finishNames = \App\FinishingOption::whereIn('id', $usedfinish)->pluck('name', 'id')->toArray();
        $boardName = optional(\App\Models\UsOrderMaterial::find($usedboard))->product_name;
        $boardLabel = ($boardName ? $boardName . ' ' : '') . '(ID ' . $usedboard . ')';

        $machines = XmlMachine::where('file_type', 2)->where('status', 1)->get();
        if ($machines->isEmpty()) {
            return 'no active machine is configured';
        }

        $perMachine = [];
        foreach ($machines as $machine) {
            $reasons = [];
            $location = $machine->location;
            $locFinish = $location ? $location->location_wise_finishing->pluck('finishing_id')->toArray() : [];

            foreach ($usedfinish as $fid) {
                if (!in_array($fid, $locFinish)) {
                    $label = ($finishNames[$fid] ?? 'Finishing') . ' (ID ' . $fid . ')';
                    $reasons['fin:' . $fid] = 'finishing ' . $label . ' is not available';
                }
            }

            $hasBoard = $location && $location->location_wise_material->where('material_id', $usedboard)->first();
            if (!$hasBoard) {
                $reasons['board'] = 'board ' . $boardLabel . ' is not available';
            }

            if ((in_array('22', $usedfinish) || in_array('23', $usedfinish)) && $machine->max_color < $detail->no_of_color) {
                $reasons['color'] = 'colors ' . $detail->no_of_color . ' exceed the machine limit';
            }

            $fits = ($detail->die_length <= $machine->length && $detail->die_width <= $machine->width)
                || ($detail->die_width <= $machine->length && $detail->die_length <= $machine->width);
            if (!$fits) {
                $reasons['size'] = 'die size ' . $detail->die_length . ' x ' . $detail->die_width
                    . ' is larger than machine size ' . $machine->length . ' x ' . $machine->width;
            }

            if (($machine->id == 23 && in_array(28, $usedfinish)) || ($machine->id == 18 && !in_array(28, $usedfinish))) {
                $reasons['rule'] = 'finishing rule does not allow this machine';
            }
            if ($machine->id == 29 && $isPlasticMold) {
                $reasons['plastic'] = 'Plastic Mold is not processed on this machine';
            }

            $perMachine[$machine->name . ' #' . $machine->id] = $reasons;
        }

        // Reasons that block every machine are the real cause.
        $common = null;
        foreach ($perMachine as $reasons) {
            $common = $common === null ? $reasons : array_intersect_key($common, $reasons);
        }
        $common = $common ?: [];

        if (!empty($common)) {
            return implode('; ', array_values($common));
        }

        $parts = [];
        foreach ($perMachine as $name => $reasons) {
            if (!empty($reasons)) {
                $parts[] = $name . ': ' . implode(', ', array_values($reasons));
            }
        }

        return $parts ? implode(' | ', $parts) : 'no machine matches the project specifications';
    }
}
if (!function_exists('isPlasticMoldDetail')) {
    /**
     * Plastic Mold: product image 166, or mold_id / mold_count, or product name.
     */
    function isPlasticMoldDetail($detail): bool
    {
        if ((int) ($detail->image ?? 0) === 166) {
            return true;
        }
        if (!empty($detail->mold_id) || (isset($detail->mold_count) && (int) $detail->mold_count > 0)) {
            return true;
        }
        $img = $detail->usOrderdelImg ?? null;
        $name = (string) (($img->img_name ?? null) ?: ($img->name ?? ''));
        if ($name !== '' && (stripos($name, 'plastic mold') !== false || stripos($name, 'plastic mould') !== false)) {
            return true;
        }
        return false;
    }
}
if (!function_exists('removeValueFromArrayNew')) {
    function removeValueFromArrayNew($array, $value)
    {

        while (($key = array_search($value, $array)) !== false) {
            unset($array[$key]);
        }
        return array_values($array); // Reindex the array
    }
}
if (!function_exists('getChildSaleRepIds')) {
    function getChildSaleRepIds()
    {
        $userIds = [];
        $user = Auth::user();
        if (checkUserRoles('sale-head')) {
            $userIds = DB::table('user_users')->where('parent_id', $user->id)->pluck('child_id')->toArray();
        } elseif (!checkUserRoles('sales')) {
            $userIds = DB::table('users')->where('role_id', 8)->pluck('id')->toArray();
        }
        $userIds[] = $user->id;
        return $userIds;
    }
}



if (!function_exists('sendInvoiceInOdoo')) {
    function sendInvoiceInOdoo($id)
    {
        $invoice = Invoice::with('customer', 'estimate_detail')->find($id);
        if (!$invoice->customer->odoo_id) {
            return ['message' => 'Customer Odoo Id Not Found', 'alert-type' => 'error'];
        }
        //check if any order is not in production then resposne eror
        $ordersPending = UsCustomerOrder::where('inv_no', $id)->where('new_status', '!=', 3)->exists();
        if ($ordersPending) {
            return ['message' => 'Orders Not In Production', 'alert-type' => 'error'];
        }
        $invoice_line_ids = [];
        foreach ($invoice->estimate_detail as $detail) {
            $invoice_line_ids[] = [0, 0, ['name' => $detail->heading . ': ' . $detail->detail, 'quantity' => $detail->unit_quantity, 'price_unit' => $detail->unit_price]];
        }
        if (isExWorkInvoice($invoice)) {
            $invoice_line_ids[] = [0, 0, ['name' => "Shipment Charges", 'quantity' => 1, 'price_unit' => (float)$invoice->shipping]];
        }
        if ($invoice->discount_amount > 0) {
            $discountInteger = 0 - intval($invoice->discount_amount);
            $invoice_line_ids[] = [0, 0, ['product_id' => 3748, 'name' => "[DISC] Discount", 'quantity' => 1, 'price_unit' => $discountInteger]];
        }
        $partner_id = $invoice->customer->odoo_id;
        $date = date('Y-m-d', strtotime($invoice->created_at));
        $odooCompanyInfo = odooCompanyInfo($invoice->customer->company_id);
        if (!$odooCompanyInfo) {
            return ['message' => "Company Not Found in Odoo", 'alert-type' => "error"];
        }
        $data = [
            'name' => @$invoice->inv_ref,
            'partner_id' => $partner_id,
            'move_type' => 'out_invoice',
            'company_id' => $odooCompanyInfo['company_id'],
            //            'company_id' => 4, //For Testing
            'journal_id' => $odooCompanyInfo['journal_id'],
            //            'journal_id' => 24, //For Testing
            'invoice_date' => $date,
            'invoice_date_due' => $date,
            'invoice_line_ids' => $invoice_line_ids,
        ];
        if ($invoice->status == 1) {
            $data['x_studio_erp_status'] = 'Cancelled';
        }
        if ($invoice->tags == 1) {
            $data['x_studio_invoice_type'] = 'Re-Invoice';
        }
        // ddWithUserId(43, $data);

        $message = "Not Sent to Odoo!\nSomething went wrong";
        $alert = 'error';
        if (isDomainLive()) {
            try {
                $odooAccountMoveService = new AccountMoveService();
                $response = $odooAccountMoveService->store($data);
                if (array_key_exists("result", $response)) {
                    $invoice->odoo_id = $response["result"];
                    $invoice->save();
                    $message = 'Sent to Odoo Successfully';
                    $alert = 'success';
                } else {
                    $message = $response["error"];
                    if (is_array($message) && array_key_exists("message", $message)) {
                        if ($message["message"] == "Odoo Server Error") {
                            $message = $message["message"] . ": " . $message["data"]["message"];
                        }
                    }
                }
            } catch (\Exception $e) {
                $message = $e->getMessage();
            }
            return ['message' => $message, 'alert-type' => $alert];
        } else {
            return ['message' => "Can't Send Invoice To Odoo from Local Server", 'alert-type' => "error"];
        }
    }
}

if (!function_exists('getCompanyIdForAccountantRole')) {
    function getCompanyIdForAccountantRole()
    {
        $allIds = BusinessCompany::pluck('id')->toArray();
        if (checkUserRoles('accountant') && !checkUserRoles('supervisor', 'accounts-manager')) {
            return checkUserRoles('colorwing-accountant') ? [2] : [1];
        }
        return $allIds;
    }
}

if (!function_exists('odooCompanyInfo')) {
    function odooCompanyInfo($company)
    {
        $businessCompany = BusinessCompany::find($company);
        if ($businessCompany) {
            return [
                'company_id' => $businessCompany->odoo_company_id,
                'journal_id' => $businessCompany->odoo_invoices_journal_id,
            ];
        }
        return null;
    }
}
if (!function_exists('orderPriceQrSerial')) {
    /**
     * Same price mark as the ColorWing job card.
     * A 3-digit price stays as itself: 742 → 742.
     * Otherwise the last two digits become two letters: 7420 → 74GS, 100000 → 1000GS.
     * Under 100 the mark is only the two letters.
     */
    function orderPriceQrSerial($orderPrice): string
    {
        $orderPrice = (float) str_replace([',', '$', ' '], '', (string) $orderPrice);
        if ($orderPrice <= 0) {
            return '';
        }

        $digits = (string) (int) round($orderPrice);
        if (strlen($digits) === 3) {
            return $digits;
        }

        $head = strlen($digits) > 2 ? substr($digits, 0, -2) : '';
        $letters = chr(random_int(65, 90)) . chr(random_int(65, 90));

        return $head . $letters;
    }
}
if (!function_exists('generateSecurePassword')) {
    function generateSecurePassword(int $length = 24)
    {
        // Character sets
        $lower = 'abcdefghijklmnopqrstuvwxyz';
        $upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        $symbols = '!@#$%^&*()-_=+[]{}<>?';

        // Combine all
        $all = $lower . $upper . $numbers . $symbols;

        $password = '';

        // Guarantee at least one from each set
        $password .= $lower[random_int(0, strlen($lower) - 1)];
        $password .= $upper[random_int(0, strlen($upper) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $symbols[random_int(0, strlen($symbols) - 1)];

        // Fill remaining length
        for ($i = 4; $i < $length; $i++) {
            $password .= $all[random_int(0, strlen($all) - 1)];
        }

        // Shuffle securely
        $password = str_shuffle($password);

        return $password;
    }
}
if (!function_exists('normalizeTrackingNumber')) {
    function normalizeTrackingNumber($tracking_number): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $tracking_number));
    }
}
if (!function_exists('isUpsTrackingNumber')) {
    /** Standard UPS: 1Z + 16 alphanumeric (e.g. 1Z03K39B0420801495). */
    function isUpsTrackingNumber($tracking_number): bool
    {
        $number = normalizeTrackingNumber($tracking_number);

        return (bool) preg_match('/^1Z[A-Z0-9]{16}$/', $number);
    }
}
if (!function_exists('trackCarrier')) {
    function trackCarrier($tracking_number)
    {
        $number = normalizeTrackingNumber($tracking_number);
        if ($number === '') {
            return '';
        }

        // Prefer explicit UPS 1Z format (covers 1Z03K39B… account numbers)
        if (isUpsTrackingNumber($number)) {
            return 'ups';
        }

        $count = strlen($number);
        if ($count == 18 || $count == 17) {
            return 'ups';
        }
        if ($count == 12) {
            return 'fadex';
        }
        if ($count == 9) {
            return 'daylight';
        }
        if ($count == 11) {
            return 'odfl';
        }

        return '';
    }
}
if (!function_exists('trackCarrierLabel')) {
    function trackCarrierLabel($tracking_number): string
    {
        $labels = [
            'ups' => 'UPS',
            'odfl' => 'ODFL',
            'fadex' => 'FedEx',
            'daylight' => 'Daylight',
        ];
        $carrier = trackCarrier($tracking_number);
        if ($carrier === '' || $carrier === null) {
            return '';
        }

        return $labels[$carrier] ?? strtoupper($carrier);
    }
}
if (!function_exists('trackCarrierUrl')) {
    function trackCarrierUrl($tracking_number): string
    {
        $number = normalizeTrackingNumber($tracking_number);
        $carrier = trackCarrier($number);
        $encoded = urlencode($number);

        if ($carrier === 'ups') {
            return 'https://www.ups.com/track?loc=en_US&tracknum=' . $encoded;
        }
        if ($carrier === 'odfl') {
            return 'https://www.odfl.com/track-shipment?pro=' . $encoded;
        }
        if ($carrier === 'fadex') {
            return 'https://www.fedex.com/fedextrack/?trknbr=' . $encoded;
        }
        if ($carrier === 'daylight') {
            return 'https://mydaylight.dylt.com/external/shipment?probill=' . $encoded;
        }

        return 'https://www.dhl.com/us-en/home/tracking.html?tracking-id=' . $encoded;
    }
}
if (!function_exists('sharePricingWhatsappUsers')) {
    function sharePricingWhatsappUsers()
    {
        return [
            ['name' => 'Mark Joseph', 'number' => '18323615772'],
            ['name' => 'Shoiab Muhammad CEO', 'number' => '17252688276'],
            ['name' => 'Haroon Elahi CEO', 'number' => '14699909878'],
            ['name' => 'Kashif Arshad', 'number' => '923244388131'],
        ];
    }
}
if (!function_exists('orderDetailZipperLabel')) {
    /**
     * Zipper text for order PDFs. Child type (for example CR Zipper (With Back Cut))
     * is stored on the query finish row, while the zipper column keeps the parent name.
     */
    function orderDetailZipperLabel($detail): string
    {
        $zipper = trim((string) ($detail->zipper ?? ''));
        if (strtolower($zipper) === 'null') {
            $zipper = '';
        }
        $detailId = $detail->id ?? null;
        if (!$detailId) {
            return $zipper;
        }

        $rows = DB::table('query_detail_finishings as qdf')
            ->join('finishing_options as fo', 'fo.id', '=', 'qdf.finishing_id')
            ->leftJoin('finishing_options as parent', 'parent.id', '=', 'fo.p_finish_id')
            ->where('qdf.query_detail_id', $detailId)
            ->whereNotNull('fo.p_finish_id')
            ->where(function ($query) {
                $query->where('fo.name', 'like', '%Zipper%')
                    ->orWhere('fo.display_name', 'like', '%Zipper%')
                    ->orWhere('parent.name', 'like', '%Zipper%');
            })
            ->get([
                'fo.name',
                'fo.display_name',
                'parent.name as parent_name',
                'parent.old_name as parent_old_name',
                'parent.display_name as parent_display_name',
            ]);

        $childLabels = [];
        foreach ($rows as $row) {
            $parentNames = array_filter([
                trim((string) ($row->parent_name ?? '')),
                trim((string) ($row->parent_old_name ?? '')),
                trim((string) ($row->parent_display_name ?? '')),
            ], function ($name) {
                return $name !== '' && strtolower($name) !== 'null';
            });
            if ($zipper !== '' && !in_array($zipper, $parentNames, true)) {
                continue;
            }
            $label = trim((string) (($row->display_name ?? '') !== '' ? $row->display_name : $row->name));
            if ($label !== '') {
                $childLabels[] = $label;
            }
        }
        $childLabels = array_values(array_unique($childLabels));
        if ($childLabels) {
            return implode(', ', $childLabels);
        }

        return $zipper;
    }
}
if (!function_exists('saveFinishingValueForMylorBag')) {
    function saveFinishingValueForMylorBag($order_taking_details, $allFinishing, $requestType)
    {
        foreach ($allFinishing as $singlefinish) {
            $explode = explode(' | ', $singlefinish);
            if (count($explode) == 2) {
                // Valid format
            } else {
                $explode = explode(' |', $explode[0]);
            }
            $finishingValue[$explode[0]] = @$explode[1];
        }

        $type = $requestType == 2 ? 1 : ($requestType == 1 ? 2 : $requestType);
        $finishingIds = FinishingOption::whereIn('name', array_keys($finishingValue))->where('file_type', $type)->pluck("id", "name")->toArray();
        $finishingGroupByAttributes = FinishingOption::whereIn('name', array_keys($finishingValue))->where('file_type', $type)->get()->groupBy("finishing_attribute")->toArray();
        $finishingGroupByAttributes = array_map(function ($item) {
            return array_column($item, "name");
        }, $finishingGroupByAttributes);
        $attr_save_column_names = FinishingAttribute::whereIn("id", array_keys($finishingGroupByAttributes))->pluck("save_column_name", "id")->toArray();
        $new_finishes = [];

        foreach ($finishingGroupByAttributes as $attr_id => $finishes) {
            if (@$new_finishes[$attr_save_column_names[$attr_id]]) {
                $new_finishes[$attr_save_column_names[$attr_id]] = array_merge($new_finishes[$attr_save_column_names[$attr_id]], $finishes);
            } else {
                $new_finishes[$attr_save_column_names[$attr_id]] = $finishes;
            }
        }

        $order_taking_details->hanghole = 0;
        $order_taking_details->tear_notch = 0;

        if (!empty($new_finishes['tear_notch']) && containsYes($new_finishes['tear_notch'])) {
            $order_taking_details->tear_notch = 1;
        }
        if (!empty($new_finishes['hanghole']) && containsYes($new_finishes['hanghole'])) {
            $order_taking_details->hanghole = 1;
            removeYes($new_finishes['hanghole']);
            if (@$new_finishes['hanghole'][0]) {
                $order_taking_details->hole = $new_finishes['hanghole'][0] ?? null;
            } else {
                return response()->json([
                    'message' => 'Hang Hole Type Not Selected',
                    'alert-type' => 'error'
                ], 400);
            }
        }
        $order_taking_details->first = json_encode(@$new_finishes['first']);
        $order_taking_details->pasting = json_encode(@$new_finishes['pasting']);
        $order_taking_details->glass = json_encode(@$new_finishes['glass']);
        $order_taking_details->extra_finishes = json_encode(@$new_finishes['extra_finishes']);
        $order_taking_details->zipper = @$new_finishes['zipper'][0];
        $order_taking_details->area = $order_taking_details->area_calculate_check;


        QueryDetailFinishing::where("query_detail_id", $order_taking_details->id)->whereNotIn("finishing_id", $finishingIds)->delete();

        foreach ($finishingValue as $finishingName => $value) {
            $finishing_id = @$finishingIds[$finishingName];
            if ($finishing_id) {
                $finishing = QueryDetailFinishing::where("query_detail_id", $order_taking_details->id)->where("finishing_id", $finishing_id)->first() ?? new QueryDetailFinishing();
                $finishing->finishing_id = $finishingIds[$finishingName];
                $finishing->value = $value;
                $finishing->query_detail_id = $order_taking_details->id;
                $finishing->save();
            } else {
                return response()->json([
                    'message' => "Finishing Name `$finishingName` with File Type `$type` not found",
                    'alert-type' => 'error'
                ], 400);
            }
        }
        return response()->json([
            'message' => "OK",
            'alert-type' => 'success'
        ]);
    }
}
if (!function_exists('zohoCliqSendPendingApprovalButtonMessage')) {
    /**
     * Send Cliq buddy message with Approve button when a PendingApproval is created.
     */
    function zohoCliqSendPendingApprovalButtonMessage($pendingApproval)
    {
        try {
            if (!isDomainLive() && $pendingApproval->user_id != 10) {
                return ['status' => 'skipped', 'message' => 'Not live domain'];
            }

            $email = getModuleWiseUserHeadEmail($pendingApproval);
            if (empty($email)) {
                \Log::warning('Cliq pending approval: no head email', [
                    'pending_approval_id' => $pendingApproval->id ?? null,
                ]);
                return ['status' => 'error', 'message' => 'No recipient email'];
            }

            $tokenResponse = (new \App\Services\Zoho\ZohoAuthService())->getAccessToken();
            if (($tokenResponse['status'] ?? '') !== 'success' || empty($tokenResponse['token'])) {
                \Log::warning('Cliq pending approval: token failed', $tokenResponse);
                return ['status' => 'error', 'message' => $tokenResponse['message'] ?? 'Token failed'];
            }

            $baseUrl = rtrim(config('zoho_cliq.api_base_url', 'https://cliq.zoho.com/api/v2'), '/');
            $timeout = (int) config('zoho_cliq.request_timeout', 60);
            $functionName = config('zoho_cliq.approval_function_name', 'ERPManagerApprovals');
            $functionOwner = config('zoho_cliq.approval_function_owner', 'linda.james@print247.us');

            $text = trim((string) ($pendingApproval->comments ?? ''));
            if ($text === '') {
                $text = trim((string) ($pendingApproval->status_name ?? 'Pending Approval'));
            }

            $payload = [
                'text' => $text,
                'card' => [
                    'title' => (string) ($pendingApproval->module_ref_no ?? ('PA-' . $pendingApproval->id)),
                    'theme' => 'prompt',
                ],
                'buttons' => [
                    [
                        'label' => 'Approve',
                        'type' => '+',
                        'key' => 'approve_' . $pendingApproval->id,
                        'action' => [
                            'type' => 'invoke.function',
                            'data' => [
                                'name' => $functionName,
                                'owner' => $functionOwner,
                            ],
                        ],
                    ],
                ],
            ];

            $response = \Illuminate\Support\Facades\Http::timeout($timeout)
                ->withHeaders([
                    'Authorization' => 'Zoho-oauthtoken ' . $tokenResponse['token'],
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post("{$baseUrl}/buddies/elijames.it@print247.us/message", $payload);

            if (!$response->successful()) {
                \Log::warning('Cliq pending approval button message failed', [
                    'pending_approval_id' => $pendingApproval->id,
                    'email' => $email,
                    'http' => $response->status(),
                    'body' => $response->body(),
                ]);
                return [
                    'status' => 'error',
                    'message' => 'HTTP ' . $response->status(),
                    'body' => $response->json(),
                ];
            }

            return ['status' => 'success', 'response' => $response->json()];
        } catch (\Throwable $e) {
            \Log::warning('Cliq pending approval button message exception: ' . $e->getMessage(), [
                'pending_approval_id' => $pendingApproval->id ?? null,
            ]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}

if (!function_exists('getOnlySelectedTierData')) {
    function getOnlySelectedTierData($data, $selected_tiers)
    {
        // ddWithUserId(43,$data,$selected_tiers);
        $new_data = [];
        foreach ($data as $key => $value) {
            $tier = $key + 1;
            if (in_array($tier, $selected_tiers)) {
                $new_data[] = $value;
            }
        }
        return $new_data;
    }
}

if (!function_exists('recoverDataFormAudit')) {
    function recoverDataFormAudit($audits)
    {
        if (gettype($audits) == "object") {
            $audits = [$audits];
            foreach ($audits as $audit) {
                $model = $audit->auditable_type;
                $class = new $model;
                $record = $class->find($audit->auditable_id);
                $oldValues = json_decode($audit->old_values, true);
                foreach ($oldValues as $key => $value) {
                    $record->$key = $value;
                }
                $record->save();
            }
        }
    }
}


if (!function_exists('calculateBusinessDays')) {
    function calculateBusinessDays($startDate, $endDate = null)
    {
        if ($endDate === null) {
            $endDate = date('Y-m-d');
        }
        $holidays = Holiday::pluck('date')
            ->map(function ($d) {
                return Carbon::parse($d)->format('Y-m-d');
            })
            ->unique()
            ->values()
            ->all();

        $isBusinessDay = function (Carbon $d) use ($holidays): bool {
            return $d->isWeekday() && ! in_array($d->format('Y-m-d'), $holidays, true);
        };

        $start = Carbon::parse($startDate);
        $end = $endDate ? Carbon::parse($endDate)->startOfDay() : Carbon::today()->startOfDay();

        if ($start->copy()->startOfDay()->equalTo($end)) {
            return 0;
        }

        $effectiveStart = $start->copy()->startOfDay();
        if ($start->hour >= 16) {
            $effectiveStart->addDay();
        }
        $guard = 0;
        while (! $isBusinessDay($effectiveStart)) {
            $effectiveStart->addDay();
            if (++$guard > 400) {
                return 0;
            }
        }

        if ($effectiveStart->gt($end)) {
            return 0;
        }

        $inclusiveBusinessDays = 0;
        $current = $effectiveStart->copy();
        while ($current->lte($end)) {
            if ($isBusinessDay($current)) {
                $inclusiveBusinessDays++;
            }
            $current->addDay();
        }

        return max(0, $inclusiveBusinessDays - 1);
    }
}

if (!function_exists('updateSkuNamesAndQty')) {
    function updateSkuNamesAndQty($order)
    {
        $sku_qty = json_decode($order->sku_qty);
        $sku_name = json_decode($order->sku_name);
        $skus = OrderSkuName::where('order_id', $order->id)->get();
        foreach ($skus as $sku_key => $sku) {
            $sku->name = $sku_name[$sku_key];
            $sku->qty = $sku_qty[$sku_key];
            $sku->save();
        }
    }
}
if (!function_exists('getQrCodesFromAiFileReader')) {
    /**
     * Get QR codes from the AI file reader API.
     *
     * @param string $firebaseUrl
     * @return array

     */
    function getQrCodesFromAiFileReader($firebaseUrl)
    {
        try {
            $baseUrl = rtrim(config('ai_file_reader.base_url', 'https://ai-file-reader.vercel.app'), '/');
            $timeout = (int) config('ai_file_reader.timeout', 120);

            $response = Http::timeout($timeout)
                ->post("{$baseUrl}/run", [
                    'url' => $firebaseUrl
                ]);

            if (!$response->successful()) {
                Log::error('AI File Reader API error: ' . $response->body());
                return [];
            }

            return $response->json();
        } catch (\Exception $e) {
            Log::error('Failed to get QR codes: ' . $e->getMessage());
            return ["error" => $e->getMessage(), "status" => "error"];
        }
    }
}


if (!function_exists('getOrderDetails')) {
    function getOrderDetails($orderNo)
    {
        $refOrderId = explode('-', $orderNo)[0];
        $order = UsCustomerOrder::with([
            'order_takingDetail:id,us_customer_order_id,job_name',
            'sku_name_all:id,name,qty,order_id',
            'shareApprove:id,serial',
            'customer:id,company_name',
            'inv_detail:id,invoice_id,query_detail_id,json,order_no,unit_quantity',
            'inv_detail.invoice_main:id,date,po_num',
            'inv_detail.invoice_main.querymain:id,project_id',
            'inv_detail.invoice_main.querymain.project:id,project_no',
        ])
            ->select('id', 'ref_order_id', 'job_date', 'customer_id', 'invoice_detail_id', 'delivery_date', 'pdf_id')
            ->where('ref_order_id', $refOrderId)
            ->orderBy('created_at', 'desc')->first();
        if (!$order) {
            return null;
        }
        $detail = $order->inv_detail->MainRfqQueryDetail;
        $finishing = getFinishesFromQueryDetail($detail);
        $extra_finishes = getExtraFinishesFromQueryDetail($detail);
        $material = getMaterialFromQueryDetail($detail);
        $product = @$detail->us_orderdel_img ? $detail->us_orderdel_img->img_name : '';
        $noOfSku = $detail->no_of_qty;
        $dimensions = implode(' x ', json_decode($detail->dimension));
        $turnaround_time = $detail->time ?? "N/A";
        $skus = $order->sku_name_all->map(function ($sku) {
            return (object)[
                'id' => $sku->id,
                'name' => $sku->name,
                'qty' => $sku->qty,
            ];
        });
        $orderDetail = compact('finishing', 'extra_finishes', 'material', 'noOfSku', 'dimensions', 'turnaround_time', 'skus', 'product');
        $projectNo = $order->inv_detail->invoice_main->querymain->project->project_no ?? "";
        return (object) array_merge([
            'id' => $order->id,
            'ref_order_id' => $order->ref_order_id,
            'order_no' => $order->order_ref,
            'order_ref' => $order->order_ref,
            'job_name' => $order->detail->job_name,
            'project_no' => $projectNo,
            'customer_id' => $order->customer_id,
            'customer_name' => $order->customer->company_name,
            'serial' => $order->shareApprove->serial,
        ], $orderDetail);
    }
}

if (!function_exists('syncCustomerWithProductionFlow')) {
    function syncCustomerWithProductionFlow($customers)
    {

        $customersData = [];
        foreach ($customers as $customer) {
            $customersData[] = [
                '_id'          => $customer->production_flow_system_id ?? null,
                'name'         => $customer->name ?? '',
                'email'        => $customer->email ?? '',
                'company_name' => $customer->company_name ?? '',
                'erp_id'       => (string) $customer->id,
                'phone'        => $customer->phone_no ?? '',
            ];
        }

        if (empty($customersData)) {
            return ['success' => false, 'message' => 'No customers to sync'];
        }

        try {
            // Split into chunks of 500 to avoid payload size limits
            $chunks = array_chunk($customersData, 500);
            $allCreated = [];
            $allUpdated = [];
            $allFailed = [];

            foreach ($chunks as $index => $chunk) {
                \Log::info("Processing chunk " . ($index + 1) . "/" . count($chunks));

                $response = Http::timeout(60)->post(productionFlowApiUrl('customers/bulk'), [
                    'customers' => $chunk
                ]);

                if ($response->successful()) {
                    $data = $response->json();

                    // Check if response has the expected structure
                    if (isset($data['data'])) {
                        $responseData = $data['data'];

                        // Merge results from this chunk
                        if (isset($responseData['created'])) {
                            $allCreated = array_merge($allCreated, $responseData['created']);
                        }
                        if (isset($responseData['updated'])) {
                            $allUpdated = array_merge($allUpdated, $responseData['updated']);
                        }
                        if (isset($responseData['failed'])) {
                            $allFailed = array_merge($allFailed, $responseData['failed']);
                        }

                        // Update production_flow_system_id for created customers
                        if (isset($responseData['created']) && is_array($responseData['created'])) {
                            foreach ($responseData['created'] as $syncedCustomer) {
                                if (isset($syncedCustomer['erp_id']) && isset($syncedCustomer['id'])) {
                                    \App\Models\Customer::where('id', $syncedCustomer['erp_id'])
                                        ->update(['production_flow_system_id' => $syncedCustomer['id']]);
                                }
                            }
                        }

                        // Update production_flow_system_id for updated customers
                        if (isset($responseData['updated']) && is_array($responseData['updated'])) {
                            foreach ($responseData['updated'] as $syncedCustomer) {
                                if (isset($syncedCustomer['erp_id']) && isset($syncedCustomer['id'])) {
                                    \App\Models\Customer::where('id', $syncedCustomer['erp_id'])
                                        ->update(['production_flow_system_id' => $syncedCustomer['id']]);
                                }
                            }
                        }
                    }

                    // Optional: Add small delay between chunks
                    if ($index < count($chunks) - 1) {
                        usleep(500000); // 500ms delay
                    }
                } else {
                    \Log::error("Chunk " . ($index + 1) . " failed with status: " . $response->status());
                    \Log::error("Response body: " . $response->body());

                    return [
                        'success' => false,
                        'status' => $response->status(),
                        'message' => $response->body(),
                        'chunk' => $index + 1
                    ];
                }
            }

            return [
                'success' => true,
                'summary' => [
                    'total_created' => count($allCreated),
                    'total_updated' => count($allUpdated),
                    'total_failed' => count($allFailed),
                ],
                'created' => $allCreated,
                'updated' => $allUpdated,
                'failed' => $allFailed,
            ];
        } catch (\Exception $e) {
            \Log::error('Customer sync exception: ' . $e->getMessage());
            \Log::error($e->getTraceAsString());

            return [
                'success' => false,
                'message' => 'Exception: ' . $e->getMessage()
            ];
        }
    }
}

if (!function_exists('makeOrderFormData')) {
    function makeOrderFormData($id)
    {
        try {
            $orderForm = UsCustomerOrder::find($id);
            $company = ['domain' => $orderForm->customer->company->domain, 'logo' => $orderForm->customer->company->logo];
            $order_detail = $orderForm->inv_detail->MainRfqQueryDetail;
            $category = DB::table("file_types")->where("type", $order_detail->type)->first();
            $category = [
                "name" => $category->name,
                "image" => $category->image
            ];
            $product = [
                "name" => $order_detail->us_orderdel_img->img_name,
                "image" => str_replace(' ', '%20', $order_detail->us_orderdel_img->name)
            ];
            $dimensionNames = json_decode($order_detail->us_orderdel_img->dimension_name);
            $dimensions = json_decode($order_detail->dimension);

            $dimensions = array_combine($dimensionNames, $dimensions);
            $customerQty = json_decode($orderForm->customer_qty);
            $skus = $orderForm->sku_name_all_with_select->mapWithKeys(function ($sku, $key) use ($customerQty) {
                $sku->name = $sku->id . " - " . $sku->name;
                $sku->customer_qty = $customerQty[$key];
                return [$key => $sku];
            })->toArray();

            if ($order_detail->no_of_qty != count($skus)) {
                return ["status" => "error", "message" => "SKU Qty Mismatch! Please Contact IT Department."];
            }

            weight_calculate_single_detail($order_detail);

            $attributeClasses = DB::table("finishing_attributes")->pluck("save_column_name", "id")->toArray();
            $finalFinishes = [];

            array_filter(array_map(function ($finish) use ($attributeClasses, &$finalFinishes) {
                if (in_array($finish->finishing_id, onlyPricingFinishIds())) {
                    return null;
                }
                $finish_value = $finish->value ? " | " . $finish->value : "";
                $finish_name = $finish->finish_name->name . $finish_value;
                $attr_name = $attributeClasses[$finish->finish_name->finishing_attribute];
                if (!array_key_exists($attr_name, $finalFinishes)) {
                    $finalFinishes[$attr_name] = [];
                }
                $finalFinishes[$attr_name][] = $finish_name;
            }, $order_detail->all_finishing));
            foreach ($finalFinishes as $key => $value) {
                $finalFinishes[$key] = implode(", ", $value);
            }
            $recommended = null;
            $finishes = [];
            if ($order_detail->type == 1 || $order_detail->type == 4) {
                $finishes = [
                    [["head" => "Processing Colors", "value" => $finalFinishes["first"] ?? ""]],
                    [["head" => "Finishes", "value" => $finalFinishes["glass"] ?? ""]],
                    [["head" => "Extra Finishes", "value" => $finalFinishes["extra_finishes"] ?? ""]],
                    [["head" => "Standard Process", "value" => $finalFinishes["pasting"] ?? ""]],
                ];
            } elseif ($order_detail->type == 2) {
                if (@$finalFinishes["hanghole"]) {
                    if ($finalFinishes["hanghole"] == "Hang Hole Yes, Round") {
                        $finalFinishes["hanghole"] = "Yes (Round)";
                    } elseif ($finalFinishes["hanghole"] == "Hang Hole Yes, Euro Slot") {
                        $finalFinishes["hanghole"] = "Yes (Euro)";
                    } else {
                        $finalFinishes["hanghole"] = "No";
                    }
                }

                if (@$finalFinishes["tear_notch"]) {
                    if ($finalFinishes["tear_notch"] == "Tear Notch Yes") {
                        $finalFinishes["tear_notch"] = "Yes";
                    } else {
                        $finalFinishes["tear_notch"] = "No";
                    }
                }
                if ($order_detail->print_machine == 'gravure') {
                    $recommended = "Production With Plates";
                }


                $finishes = [
                    [["head" => "Processing Colors", "value" => @$finalFinishes["first"] ?? ""]],
                    [
                        ["head" => "Zipper", "value" => @$finalFinishes["zipper"] ?? ""],
                        ["head" => "Thickness", "value" => @$order_detail->thickness_micro . "-Âµm" ?? ""]
                    ],
                    [
                        ["head" => "Finishes", "value" => @$finalFinishes["glass"] ?? ""],
                        ["head" => "Extra Finishes", "value" => @$finalFinishes["extra_finishes"] ?? ""]
                    ],
                    [
                        ["head" => "Tear Notch", "value" => @$finalFinishes["tear_notch"] ?? ""],
                        ["head" => "Hang Hole", "value" => @$finalFinishes["hanghole"] ?? ""]
                    ],
                ];
                if (@$order_detail->image == 51 && (int) @$orderForm->pdf_id > 19188) {
                    $filmRollFinishes = [
                        [
                            ["head" => "Outer Diameter", "value" => @$orderForm->shareApprove->outer_diameter ?? ""],
                            ["head" => "Core Diameter", "value" => @$orderForm->shareApprove->core_diameter ?? ""],
                        ],
                        [
                            ["head" => "Ups on Roll", "value" => @$orderForm->shareApprove->ups_on_roll ?? ""],
                            ["head" => "Eye Mark", "value" => @$orderForm->shareApprove->eye_mark ? ucwords(str_replace('_', ' ', @$orderForm->shareApprove->eye_mark)) : ''],
                        ],
                        [
                            ["head" => "Direction", "img" => @$orderForm->shareApprove->flimRollDirection->img ?? ""]
                        ],
                    ];
                    $finishes = array_merge($finishes, $filmRollFinishes);
                }
            } elseif ($order_detail->type == 3) {
                $finishes = [
                    [["head" => "Processing Colors", "value" => @$finalFinishes["first"] ?? ""]],
                    [
                        ["head" => "Finishes", "value" => @$finalFinishes["glass"] ?? ""],
                        ["head" => "Extra Finishes", "value" => @$finalFinishes["extra_finishes"] ?? ""]
                    ]
                ];
                $labelFinishes = [];
                if ($order_detail->label_type == 1) {
                    $labelFinishes = [
                        [
                            ["head" => "Core Dia", "value" => @$order_detail->core_dia ?? ""],
                            ["head" => "Maximum Rol Dia", "value" => @$order_detail->maximum_roll_dia ?? ""],
                        ],
                        [["head" => "No of Label Per Roll", "value" => @$order_detail->no_of_label_per_roll ?? ""]],
                        [
                            ["head" => "Direction", "value" => @$orderForm->labelDirection->value ?? "", "img" => @$orderForm->labelDirection->img ?? ""],
                            ["head" => "Query", "value" => @$orderForm->labelType->name ?? "", "img" => @$orderForm->labelType->image ?? ""]
                        ]
                    ];
                } else {
                    $labelFinishes = [["head" => "Query", "value" => @$orderForm->labelType->name ?? "", "img" => @$orderForm->labelType->image ?? ""]];
                }

                $finishes = array_merge($finishes, $labelFinishes);
            } elseif (in_array($order_detail->type, [6, 7, 8, 9, 10])) {
                $combineForOtherType = [@$finalFinishes['first'] ?? null, @$finalFinishes['glass'] ?? null, @$finalFinishes['extra_finishes'] ?? null, $finalFinishes['pasting'] ?? null];
                // dump(array_filter($combineForOtherType));
                $combineForOtherType = implode(", ", array_filter($combineForOtherType));
                // dd($combineForOtherType);
                $finishes = [
                    [["head" => "Finishes", "value" => @$combineForOtherType ?? ""]]
                ];
                if ($order_detail->type == 9) {
                    $sizes = [@$finalFinishes['glass'] ?? null, @$finalFinishes['extra_finishes'] ?? null];
                    $sizes = implode(", ", array_filter($sizes));
                    $finishes[] = [["head" => "Sizes", "value" => @$sizes ?? ""]];
                }
            }

            $extraFinishes = @$finishes["extra_finishes"] ?? "";


            $is_nfc = strpos($extraFinishes, 'Nfc Embedded') !== false || @$order_detail->image == 180;

            $data = [
                "company" => $company,
                "order_ref" => $orderForm->order_ref,
                "job_date" => $orderForm->job_date,
                "sale_rep" => $orderForm->sale_represent->name,
                "company_name" => $orderForm->customer->company_name,
                "category" => $category,
                "product" => $product,
                "is_nfc" => $is_nfc,
                "dimensions" => $dimensions,
                "project_name" => $order_detail->job_name,
                "skus" => $skus,
                "weight" => $order_detail->weight,
                "recommended" => $recommended,
                "material" => $order_detail->material->product_name ?? "",
                "finishes" => $finishes,
                "previous_order_ref" => $order_detail->previous_order_ref,
                "source_file_link_token" => (new class {
                    use GenerateEncodedToken;
                })->generateLongSafeToken($orderForm->pdf_id),
                "special_requirement" => trim($orderForm->special_requirement)
            ];
            return ["status" => "success", "data" => $data];
        } catch (\Exception $e) {
            return ["status" => "error", "message" => $e->getMessage()];
        }
    }
}
if (!function_exists('sameQtyIndication')) {
    function sameQtyIndication()
    {
        //        if(auth()->user()->id == 54){
        //            return true;
        //        }
        return false;
    }
}
if (!function_exists('statusColorForPendingApproval')) {
    function statusColorForPendingApproval($approval)
    {
        $statusName = $approval->status_name;
        if (stripos("cancel", $statusName) !== false) {
            return "red";
        }
        $module = $approval->module;
        if ($module === "query") {
            $payload = json_decode($approval->request_payload);
            if ($payload) {
                if (@$payload->status == 6) {
                    return "red";
                } else {
                    return "#f39c12";
                }
            }
        }
        if ($module == "order") {
            if ($statusName == "Payment Deferred") {
                return "#6b50d2";
            }
            if ($statusName == "Address Change") {
                return "#c9ae2b";
            }
            if ($statusName == "Flag Change") {
                return "#3370ff";
            }
            if ($statusName == "Approve Shipment") {
                return "#4B0082";
            }
            if ($statusName == "Multiple Shipment Addresses") {
                return "#0f766e";
            }
        }

        if ($module == "pdf") {
            if ($statusName == "Reverse To Designer") {
                return "#607755";
            }
        }
        return "black";
    }
}
if (!function_exists('calculateAreaForMylor')) {
    function calculateAreaForMylor($dimensions, $productId)
    {
        $w = $dimensions[0];
        $h = $dimensions[1];
        $g = @$dimensions[2];

        $area = ((($h * 2) + $g) * $w) * 6.452;

        if ($productId == 51) {
            $area = ($w * $h) * 6.452;
        }
        return $area;
    }
}

if (!function_exists('calculateAreaForLabel')) {
    function calculateAreaForLabel($dimensions)
    {
        $total_area = 1;
        if (count($dimensions) > 1) {
            foreach ($dimensions as $value) {
                if ($value != 0) {
                    $total_area *= $value;
                }
            }
        } else {
            $r = $dimensions[0] / 2;
            $r_squre = $r * $r;
            $total_area = 3.141598 * $r_squre;
        }

        return round($total_area * 6.4516, 3);
    }
}

if (!function_exists('calculateWeightForMylor')) {
    function calculateWeightForMylor($area, $thickness, $order, $actualWeight = false)
    {
        $gramage = $thickness + ($thickness * 0.125);
        if (!is_numeric($area) || !is_numeric($gramage)) {
            dd($order);
        }
        $area = $area / 10000;
        $weight = $area * $gramage;
        if ($actualWeight) {
            return $weight;
        }
        return $weight * 1.13;
    }
}

if (!function_exists('calculateWeightForLabelOrRigidOrFolding')) {
    function calculateWeightForLabelOrRigidOrFolding($area, $gramage)
    {

        $area = $area / 10000;
        $gramage = $gramage + ($gramage * 0.00);
        $weight = $area * ($gramage) * 1.13;
        return $weight;
    }
}

if (!function_exists('calculateWeightForLabel')) {
    function calculateWeightForLabel($area, $gramage, $product = null)
    {
        $area = $area / 10000;
        $gramage = $gramage + ($gramage * 0.00);
        $noOfLayers = 1;

        if ($product && $product["id"] == 232) {
            $noOfLayers = $product["no_of_layers"] ?? null;
        }
        return $area * $gramage * 1.13 * $noOfLayers;
    }
}


if (!function_exists('getProductAndShipemntBasePriceForLabels')) {
    function getProductAndShipemntBasePriceForLabels($tiers)
    {
        $baseQuery = DB::table('base_prices')->where('type', 3);
        foreach ($tiers as $index => $tier) {
            $wps = $tier["wps"];
            $basePrices = (clone $baseQuery)->where('from', '<=', $wps)->where('to', '>=', $wps)->get()->groupBy('base_price_name');
            $shipmentBasePrice = $basePrices['shipment_cost']->first();
            $productBasePrice = $basePrices['product_base']->first();
            $tier["shipment_base_price"] = $shipmentBasePrice->price;
            $tier["e_comm_discount"] = $shipmentBasePrice->e_comm_discount ?? 0;
            $tier["product_base_price"] = $productBasePrice->price;
            $tiers[$index] = $tier;
        }
        return $tiers;
    }
}

if (!function_exists('addStartupChargesForLabels')) {
    function addStartupChargesForLabels($tiers, $noOfSkus)
    {
        $noOfSkus = $noOfSkus - 1;
        $charges = DB::table("per_sku_charges")->where('name', 'label')->first();
        foreach ($tiers as $index => $tier) {
            $qty = $tier["qty"];
            $tier["startup_charges"] = $noOfSkus > 0 ? ($charges->rate * $noOfSkus) / $qty : 0;
            $tiers[$index] = $tier;
        }
        return $tiers;
    }
}

if (!function_exists('addShipmentCostInLabels')) {
    function addShipmentCostInLabels($tiers, $shipmentServiceId)
    {
        $date = date('Y-m-d');

        foreach ($tiers as $index => $tier) {
            $tier["shipment_cost"] = 0;

            $wps_new = $wps = $tier["wps"];
            $qty = $tier["qty"];
            if ($wps != 0 && $shipmentServiceId && !in_array($shipmentServiceId, [5, 10])) {

                $shipmentRate = UpsShipmentService::find($shipmentServiceId);
                if ($shipmentRate && $shipmentRate->unit == "lb") {
                    $wps_new = $wps_new * 2.20462;
                }
                $total_weight_new = (int)$wps_new + 1;

                $queryshipmentcost = QueryShipmentCost::where('query_shipment_id', $shipmentServiceId)->where("from", "<=", $total_weight_new)->where("to", ">=", $total_weight_new)->first();


                $rate = $queryshipmentcost->pak_total ?? 0;

                if ($shipmentServiceId == 9) {
                    if (@$total_weight_new > 70) {
                        $rate *= $total_weight_new;
                        $rate = $rate * 2;
                    }
                    $fuelSubCharge = DhlFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first("rate");
                    if (!$fuelSubCharge) {
                        $fuelSubCharge = DhlFuelSubcharge::latest()->first();
                    }
                    $rate_fuel = $fuelSubCharge->rate;
                    $shipmentCost = $rate + (($rate / 100) * $rate_fuel);
                } elseif ($shipmentServiceId == 2) {
                    $shipmentCost = $rate * $total_weight_new;
                } else {
                    if (@$queryshipmentcost->from > 150) {
                        $rate *= $total_weight_new;
                    }
                    $fuelSubCharge = UpsFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first("rate");
                    if (!$fuelSubCharge) {
                        $fuelSubCharge = UpsFuelSubcharge::latest()->first();
                    }
                    $rate_fuel = $fuelSubCharge->rate;
                    $fix_rate_misc = FixCharge::where('key_name', 'misc_charge')->first();
                    $shipmentCost = rate_fuel($rate, $fix_rate_misc, $rate_fuel);
                }
                $tier["shipment_cost"] = $shipmentCost / $qty;
            }
            $tiers[$index] = $tier;
        }
        return $tiers;
    }
}


if (!function_exists('defaultShipmentServiceId')) {

    function defaultShipmentServiceId()
    {
        return 9;
    }
}
if (!function_exists('setUnitPriceforLabels')) {
    function setUnitPriceforLabels($tiers, $product = null)
    {
        foreach ($tiers as $index => $tier) {
            $qty = $tier["qty"];
            $productBasePrice = $tier["product_base_price"];
            $shipmentBasePrice = $tier["shipment_base_price"];
            $startupCharges = $tier["startup_charges"];
            $shipmentCost = $tier["shipment_cost"];
            $weight = $tier["weight"];

            if (@$product["id"] == 232) {
                $no_of_layers = intval($product["id"]);
                $extra_dollor_for_layer_in_label = $no_of_layers * 0.02;

                $unitWeightKg = $weight / 1000;
                $productBasePrice += ($extra_dollor_for_layer_in_label * $qty) / ($unitWeightKg * $qty);
            }

            $tier["unit_price"] = ($weight * (($shipmentBasePrice + $productBasePrice) / 1000)) + $startupCharges + $shipmentCost;
            $tiers[$index] = $tier;
        }
        return $tiers;
    }
}

if (!function_exists('resolveCommercialInvoiceImagePath')) {
    /**
     * Absolute local filesystem path for DomPDF img src (storage/app/public).
     */
    function resolveCommercialInvoiceImagePath(?string $storedPath): ?string
    {
        if (empty($storedPath)) {
            return null;
        }

        $relativePath = ltrim(str_replace('\\', '/', $storedPath), '/');
        $candidates = [
            storage_path('app/public/' . $relativePath),
        ];

        foreach ($candidates as $filePath) {
            if (is_file($filePath)) {
                $resolved = realpath($filePath) ?: $filePath;

                return str_replace('\\', '/', $resolved);
            }
        }

        return null;
    }
}


if (!function_exists('stampOrderFormPageNumbers')) {
    /**
     * DomPDF ignores CSS @page margin boxes, so page numbers are drawn on the canvas.
     * Non-final pages also say the form continues, so the blank gap between pages is obvious.
     */
    function stampOrderFormPageNumbers($pdf): void
    {
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();

        $canvas->page_script(function (int $pageNumber, int $pageCount, $canvas, $fontMetrics) {
            $font = $fontMetrics->getFont('helvetica', 'bold');
            if (!$font) {
                return;
            }

            $width = $canvas->get_width();
            $height = $canvas->get_height();
            $size = 9;
            $color = [0.08, 0.15, 0.18];
            $pageLabel = "Page {$pageNumber} of {$pageCount}";
            $labelWidth = $fontMetrics->getTextWidth($pageLabel, $font, $size);

            $canvas->line(34, $height - 40, $width - 34, $height - 40, $color, 0.7);
            $canvas->text($width - 34 - $labelWidth, $height - 26, $pageLabel, $font, $size, $color);

            if ($pageNumber < $pageCount) {
                $canvas->text(34, $height - 26, 'Continued on next page', $font, $size, $color);
            }
        });
    }
}

if (!function_exists('commercialInvoicePdfOptions')) {
    function commercialInvoicePdfOptions(): array
    {
        return [
            // Barryvdh DomPDF 1.x replaces the complete Options instance when
            // setOptions() is called. Keep generated font files out of vendor,
            // which is read-only for the PHP-FPM user in Docker.
            'fontDir' => storage_path('fonts'),
            'fontCache' => storage_path('fonts'),
            'tempDir' => sys_get_temp_dir(),
            'isRemoteEnabled' => true,
            'enable_remote' => true,
            'isHtml5ParserEnabled' => true,
            'chroot' => realpath(base_path()),
        ];
    }
}

if (!function_exists('makeCommercialInvoicePdf')) {
    function makeCommercialInvoicePdf(Invoice $invoice, $hideSaleRep = false)
    {
        Invoice::prepareForCommercialInvoicePdf($invoice);
        $view = ($invoice->customer->company_id ?? 1) == 2
            ? 'vendor.voyager.query-account.commercialInvoiceColorwing'
            : (@$_REQUEST['version'] == '2' ? 'vendor.voyager.query-account.commercialInvoicePrint247V2' : 'vendor.voyager.query-account.commercialInvoicePrint247');

        if (@$_REQUEST['view'] == '1') {
            return view($view, compact('invoice', 'hideSaleRep'));
        }
        return Pdf::loadView($view, compact('invoice', 'hideSaleRep'))
            ->setOptions(commercialInvoicePdfOptions());
    }
}

if (!function_exists('referralPercentageLimit')) {
    function referralPercentageLimit()
    {
        return 20;
    }
}

if (!function_exists('materialStaticTags')) {
    function materialStaticTags()
    {
        return [
            'White Cardboard',
            'Silver Cardboard',
            'Holographic Cardboard',
            'C2S',
            'Artboard',
            'Artpaper',
            'Corrugated',
            'Transparent '
        ];
    }
}

if (!function_exists('calculateShipmentPerUnitFromWps')) {
    /**
     * Same math as Traits\order::ups_shipment_cost + new_rate:
     * QueryShipmentCost.pak_total (+ fuel/misc) / qty → per-unit shipment.
     *
     * @param float|int|null $wpsKg
     * @param int|float|null $qty
     * @param int|null $shipmentServiceId ups_service
     * @param string|null $asOfDate Y-m-d for fuel surcharge lookup
     * @return float|null
     */
    function calculateShipmentPerUnitFromWps($wpsKg, $qty, $shipmentServiceId, $asOfDate = null)
    {
        $shipmentServiceId = (int) $shipmentServiceId;
        $qty = (float) $qty;
        $wpsKg = (float) $wpsKg;

        if ($qty <= 0 || $wpsKg <= 0 || !$shipmentServiceId || in_array($shipmentServiceId, [5, 10], true)) {
            return null;
        }

        static $serviceCache = [];
        static $costRowCache = [];
        static $upsFuelCache = [];
        static $dhlFuelCache = [];
        static $miscCharge = null;

        if (!array_key_exists($shipmentServiceId, $serviceCache)) {
            $serviceCache[$shipmentServiceId] = \App\UpsShipmentService::find($shipmentServiceId);
        }
        $shipmentRate = $serviceCache[$shipmentServiceId];

        $totalWeightNew = $wpsKg;
        if ($shipmentRate && ($shipmentRate->unit ?? '') === 'lb') {
            $totalWeightNew = $wpsKg * 2.20462;
        }
        $totalWeightNew = (int) $totalWeightNew + 1;

        $costKey = $shipmentServiceId . ':' . $totalWeightNew;
        if (!array_key_exists($costKey, $costRowCache)) {
            $costRowCache[$costKey] = \App\QueryShipmentCost::where('query_shipment_id', $shipmentServiceId)
                ->where('from', '<=', $totalWeightNew)
                ->where('to', '>=', $totalWeightNew)
                ->first();
        }
        $queryshipmentcost = $costRowCache[$costKey];
        if (!$queryshipmentcost) {
            return null;
        }

        $rate = (float) ($queryshipmentcost->pak_total ?? 0);
        $date = $asOfDate ?: date('Y-m-d');

        if ($shipmentServiceId === 9) {
            if ($totalWeightNew > 70) {
                $rate *= $totalWeightNew;
                $rate *= 2;
            }
            if (!array_key_exists($date, $dhlFuelCache)) {
                $fuel = \App\DhlFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first(['rate'])
                    ?: \App\DhlFuelSubcharge::latest()->first(['rate']);
                $dhlFuelCache[$date] = (float) ($fuel->rate ?? 0);
            }
            $rateFuel = $dhlFuelCache[$date];
            $total = $rate + (($rate / 100) * $rateFuel);

            return round($total / $qty, 6);
        }

        if ($shipmentServiceId === 2) {
            return round(($rate * $totalWeightNew) / $qty, 6);
        }

        if ((float) ($queryshipmentcost->from ?? 0) > 150) {
            $rate *= $totalWeightNew;
        }

        if (!array_key_exists($date, $upsFuelCache)) {
            $fuel = \App\UpsFuelSubcharge::where('from', '<=', $date)->where('to', '>=', $date)->first(['rate'])
                ?: \App\UpsFuelSubcharge::latest()->first(['rate']);
            $upsFuelCache[$date] = (float) ($fuel->rate ?? 0);
        }
        $rateFuel = $upsFuelCache[$date];

        if ($miscCharge === null) {
            $miscCharge = \App\FixCharge::where('key_name', 'misc_charge')->first();
        }

        $totalRate = function_exists('rate_fuel') && $miscCharge
            ? (float) (int) rate_fuel($rate, $miscCharge, $rateFuel)
            : (float) (int) ($rate + ($rate * (($miscCharge->percentage ?? 0) / 100)));

        return round($totalRate / $qty, 6);
    }
}

if (!function_exists('getMylarBagsSentToProduction')) {
    /**
     * Mylar bags (type=2) sent to production (new_status=3) in China (country=2) for given months.
     * Default: June + July of the given year (defaults to current year).
     *
     * Returns rows with: shape, size, finishing, sku, qty, sale_price, cost_price
     * sale_price from invoice_details.unit_price.
     * shipment/unit calculated from WPS + ups_service (QueryShipmentCost / new_rate formula).
     * product_cost_price / cost_price comes from dulux_combines.usd_unit_cost (matched on po = ref_order_id).
     * total_cost_price = product_cost_price + shipment (per unit).
     * total_cost_amount = total_cost_price × qty.
     *
     * @param int|null $year
     * @param array $months
     * @return \Illuminate\Support\Collection
     */
    function getMylarBagsSentToProduction($year = null, array $months = [6, 7])
    {
        $year = $year ?: (int) date('Y');
        $months = array_values(array_unique(array_map('intval', $months)));
        if (empty($months)) {
            $months = [6, 7];
        }

        $monthList = implode(',', array_map('intval', $months));

        $orders = \App\Models\UsCustomerOrder::query()
            ->where('new_status', 3)
            ->where('country', 2) // China only
            ->whereYear('job_date', $year)
            ->whereRaw("MONTH(job_date) IN ({$monthList})")
            ->where(function ($q) {
                $q->whereHas('queryDetail', function ($qq) {
                    $qq->where('type', 2)->whereNull('deleted_at');
                })->orWhereHas('detail', function ($qq) {
                    $qq->where('detail_type', 2);
                });
            })
            ->with([
                'queryDetail.usOrderdelImg',
                'queryDetail.all_finishing.finish_name',
                'queryDetail.sku_all',
                'detail',
                'usOrderImg',
                'sku_name_all',
                'inv_detail' => function ($q) {
                    $q->withoutGlobalScopes();
                },
                'customer',
            ])
            ->orderBy('job_date')
            ->orderBy('id')
            ->get();

        // Cost price from dulux_combines (po = ref_order_id), prefer usd_unit_cost
        $duluxCostByPo = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('dulux_combines') && $orders->isNotEmpty()) {
            $poKeys = $orders->pluck('ref_order_id')
                ->filter(function ($po) {
                    return $po !== null && $po !== '';
                })
                ->map(function ($po) {
                    return (string) $po;
                })
                ->unique()
                ->values()
                ->all();

            if (!empty($poKeys)) {
                $duluxCostByPo = \Illuminate\Support\Facades\DB::table('dulux_combines')
                    ->whereIn('po', $poKeys)
                    ->select('po', 'usd_unit_cost', 'unit_cost_after')
                    ->get()
                    ->keyBy(function ($row) {
                        return (string) $row->po;
                    });
            }
        }

        // Sale price from invoice_details — fill gaps when invoice_detail_id is missing
        $invoiceByOrderNo = collect();
        $missingOrderNos = $orders->filter(function ($order) {
            return !$order->inv_detail && $order->order_no;
        })->pluck('order_no')->unique()->values()->all();

        if (!empty($missingOrderNos)) {
            $invoiceByOrderNo = \Illuminate\Support\Facades\DB::table('invoice_details')
                ->whereIn('order_no', $missingOrderNos)
                ->where('status', 1)
                ->select('order_no', 'unit_price', 'unit_quantity', 'line_total', 'shipping', 'json')
                ->orderByDesc('id')
                ->get()
                ->unique('order_no')
                ->keyBy('order_no');
        }

        return $orders->map(function (\App\Models\UsCustomerOrder $order) use ($duluxCostByPo, $invoiceByOrderNo) {
            $qd = $order->queryDetail;
            $img = ($qd && $qd->usOrderdelImg) ? $qd->usOrderdelImg : $order->usOrderImg;
            $inv = $order->inv_detail;
            if (!$inv && $order->order_no && $invoiceByOrderNo->has($order->order_no)) {
                $inv = $invoiceByOrderNo->get($order->order_no);
            }

            $invJson = null;
            if ($inv && !empty($inv->json)) {
                $invJson = is_string($inv->json) ? json_decode($inv->json) : $inv->json;
            }

            $invQty = $inv && isset($inv->unit_quantity) && $inv->unit_quantity !== null && $inv->unit_quantity !== ''
                ? (int) $inv->unit_quantity
                : null;

            $tier = 1;
            if ($qd) {
                $matched = false;
                for ($t = 1; $t <= 3; $t++) {
                    $raw = $qd->{'sku_qty' . $t} ?? null;
                    $sum = is_array($raw)
                        ? array_sum($raw)
                        : array_sum(json_decode($raw ?? '[]', true) ?: []);
                    if ($invQty !== null && $sum === $invQty && $sum > 0) {
                        $tier = $t;
                        $matched = true;
                        break;
                    }
                }
                if (!$matched) {
                    for ($t = 1; $t <= 3; $t++) {
                        $raw = $qd->{'sku_qty' . $t} ?? null;
                        $sum = is_array($raw)
                            ? array_sum($raw)
                            : array_sum(json_decode($raw ?? '[]', true) ?: []);
                        if ($sum > 0) {
                            $tier = $t;
                            break;
                        }
                    }
                }
            }

            $finishes = '';
            $finishNames = collect();
            $finishIds = collect();
            if ($qd && $qd->relationLoaded('all_finishing') && $qd->all_finishing->isNotEmpty()) {
                $finishNames = $qd->all_finishing
                    ->map(function ($f) {
                        return optional($f->finish_name)->name;
                    })
                    ->filter()
                    ->unique()
                    ->values();
                $finishIds = $qd->all_finishing->pluck('finishing_id')->map(function ($id) {
                    return (int) $id;
                });
                $finishes = $finishNames->implode(' + ');
            }
            if ($finishes === '' && $qd && function_exists('getFinishesFromQueryDetail')) {
                $finishes = (string) getFinishesFromQueryDetail($qd);
            }

            // Prefer invoice JSON snapshot for finish-related fields when present
            $glassList = [];
            $extraList = [];
            $cutList = [];
            $zipper = null;
            if ($invJson) {
                $decodeList = function ($value) {
                    if (is_array($value)) {
                        return array_values(array_filter($value, function ($v) {
                            return $v !== null && $v !== '';
                        }));
                    }
                    if (is_string($value) && $value !== '') {
                        $decoded = json_decode($value, true);
                        if (is_array($decoded)) {
                            return array_values(array_filter($decoded, function ($v) {
                                return $v !== null && $v !== '';
                            }));
                        }
                    }
                    return [];
                };
                $glassList = $decodeList($invJson->glass ?? null);
                $extraList = $decodeList($invJson->extra_finishes ?? null);
                $cutList = $decodeList($invJson->cut ?? null);
                $zipper = $invJson->zipper ?? null;
                if (!empty($invJson->all_finishing) && is_array($invJson->all_finishing)) {
                    foreach ($invJson->all_finishing as $af) {
                        $af = (object) $af;
                        $fid = (int) ($af->finishing_id ?? 0);
                        if ($fid) {
                            $finishIds->push($fid);
                        }
                        $fname = null;
                        if (isset($af->finish_name)) {
                            $fn = is_array($af->finish_name) ? (object) $af->finish_name : $af->finish_name;
                            $fname = is_object($fn) ? ($fn->name ?? null) : null;
                        }
                        if ($fname) {
                            $finishNames->push($fname);
                        }
                    }
                    $finishIds = $finishIds->unique()->values();
                    $finishNames = $finishNames->filter()->unique()->values();
                }
            }
            if ($qd) {
                if ($zipper === null || $zipper === '') {
                    $zipper = $qd->zipper ?: null;
                }
                if (empty($glassList) && !empty($qd->glass)) {
                    $glassList = is_array($qd->glass) ? $qd->glass : (json_decode($qd->glass, true) ?: []);
                }
                if (empty($extraList) && !empty($qd->extra_finishes)) {
                    $extraList = is_array($qd->extra_finishes) ? $qd->extra_finishes : (json_decode($qd->extra_finishes, true) ?: []);
                }
                if (empty($cutList) && !empty($qd->cut)) {
                    $cutList = is_array($qd->cut) ? $qd->cut : (json_decode($qd->cut, true) ?: []);
                }
            }

            $allFinishText = $finishNames
                ->merge($glassList)
                ->merge($extraList)
                ->merge($cutList)
                ->filter()
                ->map(function ($v) {
                    return (string) $v;
                })
                ->values();

            // Corner: rounded / sharp
            $corner = null;
            if ($finishIds->intersect([19])->isNotEmpty()) {
                $corner = 'Rounded';
            } elseif ($finishIds->intersect([20])->isNotEmpty()) {
                $corner = 'Sharp';
            } else {
                foreach ($allFinishText as $name) {
                    $n = strtolower($name);
                    if (strpos($n, 'rounded') !== false) {
                        $corner = 'Rounded';
                        break;
                    }
                    if (strpos($n, 'sharp') !== false) {
                        $corner = 'Sharp';
                        break;
                    }
                }
            }

            // Spot UV or 3D Raised UV → Yes / No
            $spotOrRaisedUv = 'No';
            $spotIds = [9, 289, 10, 298];
            if ($finishIds->intersect($spotIds)->isNotEmpty()) {
                $spotOrRaisedUv = 'Yes';
            } else {
                foreach ($allFinishText as $name) {
                    $n = strtolower(str_replace(['-', '_'], ' ', $name));
                    if (
                        (strpos($n, 'spot uv') !== false || strpos($n, 'spotuv') !== false)
                        || (strpos($n, '3d') !== false && strpos($n, 'uv') !== false)
                        || strpos($n, 'raised') !== false
                    ) {
                        $spotOrRaisedUv = 'Yes';
                        break;
                    }
                }
            }

            // NFC → Yes / No (finishing id 181)
            $nfc = 'No';
            $nfcIds = [181];
            if (class_exists(\App\Constants\MylorFinishingIds::class)) {
                $nfcIds[] = (int) \App\Constants\MylorFinishingIds::NFC;
                $nfcIds = array_values(array_unique($nfcIds));
            }
            if ($finishIds->intersect($nfcIds)->isNotEmpty()) {
                $nfc = 'Yes';
            } else {
                foreach ($allFinishText as $name) {
                    if (stripos((string) $name, 'nfc') !== false) {
                        $nfc = 'Yes';
                        break;
                    }
                }
            }
            // Also Yes if production order has nfc_file attached
            if ($nfc === 'No' && !empty($order->nfc_file)) {
                $nfc = 'Yes';
            }

            // Finish: Gloss / Matt / Softtouch
            $finishType = null;
            $finishCandidates = !empty($glassList) ? $glassList : $allFinishText->all();
            foreach ($finishCandidates as $name) {
                $n = strtolower(str_replace(['-', '_'], ' ', (string) $name));
                if (strpos($n, 'softtouch') !== false || strpos($n, 'soft touch') !== false) {
                    $finishType = 'Softtouch';
                    break;
                }
                if (strpos($n, 'matt') !== false || strpos($n, 'matte') !== false) {
                    $finishType = 'Matt';
                    break;
                }
                if (strpos($n, 'gloss') !== false) {
                    $finishType = 'Gloss';
                    break;
                }
            }

            // Custom shape: Yes if product name suggests custom
            $shapeName = optional($img)->img_name;
            $customShape = 'No';
            if ($shapeName && stripos($shapeName, 'custom') !== false) {
                $customShape = 'Yes';
            }

            $size = $order->dimension_view;
            if (($size === null || $size === '') && $qd && $qd->dimension) {
                $dims = is_array($qd->dimension) ? $qd->dimension : json_decode($qd->dimension, true);
                if (is_array($dims) && count($dims)) {
                    $size = implode(' x ', $dims);
                }
            }
            if (($size === null || $size === '') && $invJson && !empty($invJson->dimension)) {
                $dims = is_array($invJson->dimension) ? $invJson->dimension : json_decode($invJson->dimension, true);
                if (is_array($dims) && count($dims)) {
                    $size = implode(' x ', $dims);
                }
            }

            // no_of_qty = No of SKU (canonical); fallback to counting sku rows
            $skuCount = null;
            if ($qd && $qd->no_of_qty !== null && $qd->no_of_qty !== '') {
                $skuCount = (int) $qd->no_of_qty;
            } elseif ($order->sku_name_all && $order->sku_name_all->isNotEmpty()) {
                $skuCount = $order->sku_name_all->count();
            } elseif ($qd && $qd->relationLoaded('sku_all') && $qd->sku_all->isNotEmpty()) {
                $skuCount = $qd->sku_all->count();
            } else {
                $rawSkuName = $order->sku_name ?: (optional($qd)->sku_name);
                if (is_string($rawSkuName) && str_starts_with(trim($rawSkuName), '[')) {
                    $decoded = json_decode($rawSkuName, true);
                    $skuCount = is_array($decoded) ? count(array_filter($decoded)) : null;
                } elseif ($order->sku_qty) {
                    $decodedQty = is_array($order->sku_qty) ? $order->sku_qty : json_decode($order->sku_qty, true);
                    $skuCount = is_array($decodedQty) ? count(array_filter($decodedQty, function ($v) {
                        return $v !== null && $v !== '' && (float) $v != 0.0;
                    })) : null;
                }
            }

            $qty = $invQty;
            if ($qty === null && $order->sku_name_all && $order->sku_name_all->isNotEmpty()) {
                $qty = (int) $order->sku_name_all->sum('qty');
            }
            if ($qty === null || $qty === 0) {
                $rawSkuQty = $order->sku_qty;
                $decodedQty = is_array($rawSkuQty) ? $rawSkuQty : json_decode($rawSkuQty ?? '[]', true);
                $qty = is_array($decodedQty) ? (int) array_sum($decodedQty) : null;
            }

            $salePrice = null;
            $saleTotal = null;
            $shipment = null; // per-unit calculated from WPS

            // Match tier from invoice JSON sku_qty when available
            if ($invJson && $invQty !== null) {
                for ($t = 1; $t <= 3; $t++) {
                    $col = 'sku_qty' . $t;
                    $raw = $invJson->$col ?? null;
                    if (is_string($raw)) {
                        $raw = json_decode($raw, true);
                    }
                    $sum = is_array($raw) ? array_sum($raw) : 0;
                    if ($sum === $invQty && $sum > 0) {
                        $tier = $t;
                        break;
                    }
                }
            }

            if ($inv) {
                if ($inv->unit_price !== null && $inv->unit_price !== '' && is_numeric($inv->unit_price)) {
                    $salePrice = (float) $inv->unit_price;
                }
                if ($inv->line_total !== null && $inv->line_total !== '' && is_numeric($inv->line_total)) {
                    $saleTotal = (float) $inv->line_total;
                }
            }
            if ($saleTotal === null && $salePrice !== null && $qty) {
                $saleTotal = round($salePrice * (float) $qty, 4);
            }

            // Shipment / unit = calculate from WPS (same as ups_shipment_cost / new_rate)
            $decodeTierArray = function ($value) {
                if (is_array($value)) {
                    return $value;
                }
                if (is_string($value) && $value !== '') {
                    $decoded = json_decode($value, true);
                    return is_array($decoded) ? $decoded : null;
                }
                return null;
            };

            $wpsArr = null;
            $upsServiceId = null;
            if ($invJson) {
                $wpsArr = $decodeTierArray($invJson->wps ?? null);
                $upsServiceId = $invJson->ups_service ?? null;
            }
            if (($wpsArr === null || $upsServiceId === null) && $qd) {
                if ($wpsArr === null) {
                    $wpsArr = $decodeTierArray($qd->wps ?? null);
                }
                if ($upsServiceId === null) {
                    $upsServiceId = $qd->ups_service ?? null;
                }
            }

            $idx = $tier - 1;
            $wpsKg = (is_array($wpsArr) && isset($wpsArr[$idx]) && is_numeric($wpsArr[$idx]))
                ? (float) $wpsArr[$idx]
                : null;
            $asOfDate = $order->job_date
                ? date('Y-m-d', strtotime((string) $order->job_date))
                : date('Y-m-d');

            if ($wpsKg !== null && $qty && $upsServiceId) {
                $shipment = calculateShipmentPerUnitFromWps($wpsKg, $qty, $upsServiceId, $asOfDate);
            }

            // Cost from dulux_combines.usd_unit_cost (fallback unit_cost_after)
            $costPrice = null;
            $poKey = $order->ref_order_id !== null && $order->ref_order_id !== ''
                ? (string) $order->ref_order_id
                : null;
            if ($poKey !== null && $duluxCostByPo->has($poKey)) {
                $duluxRow = $duluxCostByPo->get($poKey);
                if ($duluxRow->usd_unit_cost !== null && (float) $duluxRow->usd_unit_cost != 0.0) {
                    $costPrice = (float) $duluxRow->usd_unit_cost;
                } elseif ($duluxRow->unit_cost_after !== null && $duluxRow->unit_cost_after !== '') {
                    $costPrice = (float) $duluxRow->unit_cost_after;
                }
            }

            $totalCostPrice = null;
            if ($costPrice !== null || $shipment !== null) {
                $totalCostPrice = round(((float) ($costPrice ?? 0)) + ((float) ($shipment ?? 0)), 6);
            }

            return [
                'order_id'           => $order->id,
                'order_ref'          => $order->order_ref,
                'ref_order_id'       => $order->ref_order_id,
                'order_no'           => $order->ref_order_id ?: $order->order_ref,
                'job_date'           => $order->job_date,
                'customer'           => optional($order->customer)->company_name,
                'shape'              => $shapeName,
                'size'               => $size,
                'zipper'             => $zipper,
                'sku'                => $skuCount,
                'qty'                => $qty,
                'corner'             => $corner,
                'spot_or_raised_uv'  => $spotOrRaisedUv,
                'nfc'                => $nfc,
                'finish_type'        => $finishType,
                'custom_shape'       => $customShape,
                'finishing'          => $finishes,
                'sale_price'         => $salePrice,
                'cost_price'         => $costPrice,
                'product_cost_price' => $costPrice,
                'product_cost_total' => ($costPrice !== null && $qty)
                    ? round($costPrice * (float) $qty, 4)
                    : null,
                'shipment'           => $shipment,
                'wps'                => $wpsKg,
                'shipment_total'     => ($shipment !== null && $qty) ? round($shipment * (float) $qty, 4) : null,
                'total_cost_price'   => $totalCostPrice,
                'total_cost_amount'  => ($totalCostPrice !== null && $qty)
                    ? round($totalCostPrice * (float) $qty, 4)
                    : null,
                'sale_total'         => $saleTotal,
                'tier'               => $tier,
            ];
        })->values();
    }
}

if (!function_exists('applyShipmentTrackingPackingJoin')) {
    /**
     * Join us_shipment_tracking to a packing-list id column via pivot (+ legacy packing_id).
     *
     * @param  \Illuminate\Database\Query\Builder|\Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $packingListIdColumn  e.g. 'plo.packing_list_id' or 'us_order_packing_lists.id'
     * @param  string  $stAlias
     * @param  string  $joinType  inner|left
     * @return mixed
     */
    function applyShipmentTrackingPackingJoin($query, string $packingListIdColumn, string $stAlias = 'st', string $joinType = 'inner')
    {
        $method = $joinType === 'left' ? 'leftJoin' : 'join';

        if (\App\Models\UsShipmentTracking::pivotReady()) {
            $link = $stAlias . '_link';
            $subSql = '
                SELECT us_shipment_tracking_id AS tracking_id, packing_list_id
                FROM us_shipment_tracking_packing_lists
                UNION
                SELECT id AS tracking_id, packing_id AS packing_list_id
                FROM us_shipment_tracking
                WHERE packing_id IS NOT NULL
            ';
            $query->{$method}(
                \Illuminate\Support\Facades\DB::raw('(' . $subSql . ') as `' . $link . '`'),
                $link . '.packing_list_id',
                '=',
                $packingListIdColumn
            );
            $query->{$method}(
                'us_shipment_tracking as ' . $stAlias,
                $stAlias . '.id',
                '=',
                $link . '.tracking_id'
            );

            return $query;
        }

        $query->{$method}(
            'us_shipment_tracking as ' . $stAlias,
            $stAlias . '.packing_id',
            '=',
            $packingListIdColumn
        );

        return $query;
    }
}

if (!function_exists('phoneDigitMatchKeys')) {
    /**
     * Digits-only match keys for a phone string.
     * "+1 (254) 523-7676", "1 (254) 523-7676", "(254) 523-7676", "2545237676"
     * all share "2545237676".
     */
    function phoneDigitMatchKeys($phone): array
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        $digits = is_string($digits) ? $digits : '';
        if ($digits === '' || strlen($digits) < 7) {
            return [];
        }

        $keys = [$digits];
        if (strlen($digits) >= 10) {
            $keys[] = substr($digits, -10);
        }
        if (strlen($digits) === 11 && $digits[0] === '1') {
            $keys[] = substr($digits, 1);
        }

        return array_values(array_unique(array_filter($keys)));
    }
}

if (!function_exists('customerPrimaryPhoneMatchKey')) {
    /**
     * Best digits match key from phone_no / whatsapp / mobile (prefers last 10).
     */
    function customerPrimaryPhoneMatchKey($customer): string
    {
        foreach (['phone_no', 'whatsapp', 'mobile'] as $col) {
            $keys = phoneDigitMatchKeys(is_object($customer) ? ($customer->{$col} ?? '') : '');
            if (empty($keys)) {
                continue;
            }
            foreach ($keys as $key) {
                if (strlen($key) === 10) {
                    return $key;
                }
            }
            return (string) $keys[0];
        }

        return '';
    }
}

if (!function_exists('machine29_click_plan')) {
    /**
     * One machine 29 sheet. Click length is 1117.6 mm.
     */
    function machine29_click_plan($cutSheetSize, $ups, $copies = 0, $wastageCopies = 0): array
    {
        $parts = preg_split('/\s+/', trim(str_ireplace('mm', '', (string) $cutSheetSize))) ?: [];
        $web = isset($parts[0]) && is_numeric($parts[0]) ? (float) $parts[0] : 0;
        $cutoff = isset($parts[1]) && is_numeric($parts[1]) ? (float) $parts[1] : 0;
        $ups = (int) $ups;
        $placements = $cutoff > 0 ? (int) floor(1117.6 / $cutoff) : 0;
        $upsPerClick = $placements * $ups;
        $totalSheets = (float) $copies;
        $wasteSheets = min($totalSheets, max(0, (float) $wastageCopies));
        $goodSheets = $totalSheets - $wasteSheets;
        $runningMeter = ($goodSheets * $cutoff) / 1000;
        $wasteMeter = ($wasteSheets * $cutoff) / 1000;
        $totalRunningMeter = $runningMeter + $wasteMeter;
        $totalClick = ($placements > 0 && $goodSheets > 0) ? (int) ceil($goodSheets / $placements) : 0;

        return [
            'ups' => $ups,
            'cutoff' => $cutoff,
            'web' => $web,
            'placements_per_click' => $placements,
            'ups_per_click' => $upsPerClick,
            'running_meter' => (int) round($runningMeter),
            'waste' => (int) round($wasteMeter),
            'total_running_meter' => (int) round($totalRunningMeter),
            'sqm' => (int) round($totalRunningMeter * ($web / 1000)),
            'click' => $totalClick,
            'total_quantity' => (int) round($goodSheets * $ups),
            'impression' => (int) round($goodSheets),
        ];
    }
}

if (!function_exists('machine29_plan')) {
    /**
     * Whole machine 29 plan. Sheet numbers per layout, Printing Labour once at the end.
     */
    function machine29_plan($plan): array
    {
        $layouts = [];
        $totals = [
            'running_meter' => 0,
            'waste' => 0,
            'total_running_meter' => 0,
            'sqm' => 0,
            'click' => 0,
            'total_quantity' => 0,
            'impression' => 0,
        ];
        $detail = null;

        foreach ($plan->layouts as $layout) {
            $row = machine29_click_plan(
                $layout->CutSheetSize,
                $layout->TotalStationsCount,
                $layout->Copies,
                $layout->WastageCopies
            );
            $layouts[$layout->id] = $row;
            foreach ($totals as $key => $value) {
                $totals[$key] += $row[$key];
            }
            if (!$detail) {
                $placed = $layout->placedObjects->first();
                $detail = $placed ? $placed->query_detail : null;
            }
        }

        $projects = [];
        foreach ($plan->layouts as $layout) {
            $byOrder = [];
            foreach ($layout->placedObjects as $object) {
                $orderNo = $object->order_no;
                if (!isset($byOrder[$orderNo])) {
                    $byOrder[$orderNo] = ['area' => 0, 'detail' => $object->query_detail];
                }
                $byOrder[$orderNo]['area'] += (float) $object->AreaUsage;
            }
            $copies = (float) ($layout->Copies ?? 0);
            $wasteCopies = (float) ($layout->WastageCopies ?? 0);
            foreach ($byOrder as $orderNo => $info) {
                $share = $info['area'] / 100;
                if ($share <= 0 || !$info['detail']) {
                    continue;
                }
                $row = machine29_click_plan($layout->CutSheetSize, (int) $layout->TotalStationsCount, $copies * $share, $wasteCopies * $share);
                if (!isset($projects[$orderNo])) {
                    $projects[$orderNo] = [
                        'detail' => $info['detail'],
                        'ups' => 0,
                        'running_meter' => 0,
                        'sqm' => 0,
                        'click' => 0,
                        'extra' => 0,
                    ];
                }
                $projects[$orderNo]['ups'] = max((int) $projects[$orderNo]['ups'], (int) $layout->TotalStationsCount);
                $projects[$orderNo]['running_meter'] += (float) $row['total_running_meter'];
                $projects[$orderNo]['sqm'] += (float) $row['sqm'];
                $projects[$orderNo]['click'] += (float) $row['click'];
            }
        }

        $labour = [
            'norration' => 'Printing Labour',
            'qty' => 0,
            'unit' => 'min',
            'cost' => 0,
            'total' => 0,
            'logs' => '',
        ];
        $machine = $plan->xml_machine;
        $labourMachine = ($machine && $projects) ? $machine : null;

        $sqmCosts = [];
        $clickCosts = [];
        $countryId = $machine->country ?? null;
        $finishSqm = [];
        $finishStartups = [];
        $punchCosts = [];
        $punchFinish = null;
        $materialSqm = [];
        $finishClicks = [];
        $runningCosts = [];
        $finishRunning = [];
        $runningStartups = [];
        $oneJob = new \stdClass();
        $oneJob->layouts = collect([1]);
        foreach ($projects as $orderNo => $project) {
            $rowDetail = $project['detail'];
            $projectExtra = 0;
            $projectRows = [];
            if ($labourMachine && (float) ($labourMachine->printing_optimum_speed ?? 0) > 0 && $project['running_meter'] > 0) {
                try {
                    $row = (new \App\Services\MylorBagForUsaPricing())->printingLabourTime($rowDetail, $labourMachine, $project['running_meter'], $oneJob);
                    $projectExtra += (float) $row['total_price'];
                    $projectRows[] = ['norration' => 'Printing Labour', 'qty' => (float) $row['qty'], 'unit' => 'min', 'cost' => $row['cost'], 'total' => round((float) $row['total_price'], 3)];
                    $labour['qty'] += (float) $row['qty'];
                    $labour['cost'] = $row['cost'];
                    $labour['total'] += (float) $row['total_price'];
                    $labour['logs'] .= ($labour['logs'] ? "\n" : '') . 'Project ' . $orderNo . ': ' . $row['qty_logs'];
                } catch (\Throwable $e) {
                }
            }
            if ($machine && $countryId && $project['sqm'] > 0) {
                foreach ($rowDetail->all_finishing_name as $option) {
                    if (stripos((string) $option->name, 'CIP') !== false || stripos((string) $option->name, 'punch') !== false) {
                        continue;
                    }
                    $price = $option->finishing_source_prices
                        ->where('country_source_id', $countryId)
                        ->where('machine_id', $machine->id)
                        ->first();
                    $rate = (float) ($price->sqm_price ?? 0);
                    $isDoubleTape = (int) $option->id === 46 || stripos((string) $option->name, 'double tape') !== false;
                    if ($rate <= 0 && $isDoubleTape) {
                        // No sqm price set yet: use the old per-unit price as the per-sqm rate.
                        $rate = (float) ($price->unit_price ?? 0);
                    }
                    if ($rate <= 0) {
                        continue;
                    }
                    // Double Tape (finish 46) on a blister (product 47) covers only half of the blister,
                    // so charge half of the project sqm.
                    $finishSqmQty = (float) $project['sqm'];
                    $halfNote = '';
                    if ($isDoubleTape && (int) ($rowDetail->image ?? 0) === 47) {
                        $finishSqmQty = $finishSqmQty / 2;
                        $halfNote = ' (half, blister double tape)';
                    }
                    $line = round($finishSqmQty * $rate, 3);
                    $projectExtra += $line;
                    $projectRows[] = ['norration' => trim((string) $option->name) . ' / Sqm', 'qty' => $finishSqmQty, 'unit' => 'sqm', 'cost' => $rate, 'total' => $line];
                    if ($isDoubleTape) {
                        // Double Tape startup: once, only for a project that really has this finish.
                        $tapeStartup = (float) ($price->startup_price ?? 0);
                        if ($tapeStartup > 0) {
                            $projectExtra += $tapeStartup;
                            $projectRows[] = ['norration' => trim((string) $option->name) . ' / Startup', 'qty' => 1, 'unit' => 'unit', 'cost' => $tapeStartup, 'total' => round($tapeStartup, 3)];
                            if (!isset($finishStartups[$option->id])) {
                                $finishStartups[$option->id] = ['name' => trim((string) $option->name), 'rate' => $tapeStartup, 'count' => 0, 'total' => 0, 'logs' => ''];
                            }
                            $finishStartups[$option->id]['count']++;
                            $finishStartups[$option->id]['total'] += $tapeStartup;
                            $finishStartups[$option->id]['logs'] .= ($finishStartups[$option->id]['logs'] ? "\n" : '') . 'Project ' . $orderNo . ': startup ' . $tapeStartup;
                        }
                    }
                    if (!isset($finishSqm[$option->id])) {
                        $finishSqm[$option->id] = ['name' => $option->name, 'rate' => $rate, 'sqm' => 0, 'total' => 0, 'logs' => ''];
                    }
                    $finishSqm[$option->id]['sqm'] += $finishSqmQty;
                    $finishSqm[$option->id]['total'] += $line;
                    $finishSqm[$option->id]['logs'] .= ($finishSqm[$option->id]['logs'] ? "\n" : '') . 'Project ' . $orderNo . ': ' . $finishSqmQty . ' sqm' . $halfNote . ' x ' . $rate . ' = ' . $line;
                }
                $mat = $rowDetail->material;
                if ($mat) {
                    $price = $mat->finishing_source_prices
                        ->where('country_source_id', $countryId)
                        ->where('machine_id', $machine->id)
                        ->first();
                    $rate = (float) ($price->sqm_price ?? 0);
                    if ($rate > 0) {
                        $line = round($project['sqm'] * $rate, 3);
                        $projectExtra += $line;
                        $matName = $mat->product_name ?? $mat->name;
                        $projectRows[] = ['norration' => $matName . ' / Sqm', 'qty' => (float) $project['sqm'], 'unit' => 'sqm', 'cost' => $rate, 'total' => $line];
                        if (!isset($materialSqm[$mat->id])) {
                            $materialSqm[$mat->id] = ['name' => $matName, 'rate' => $rate, 'sqm' => 0, 'total' => 0, 'logs' => ''];
                        }
                        $materialSqm[$mat->id]['sqm'] += $project['sqm'];
                        $materialSqm[$mat->id]['total'] += $line;
                        $materialSqm[$mat->id]['logs'] .= ($materialSqm[$mat->id]['logs'] ? "\n" : '') . 'Project ' . $orderNo . ': ' . $project['sqm'] . ' sqm x ' . $rate . ' = ' . $line;
                    }
                }
            }
            // "Lamination Running Pricing" finish (id 328): when the project has a lamination finish,
            // charge running meter x running_meter_price of finish 328 on this machine.
            if ($machine && $countryId && $project['running_meter'] > 0) {
                $hasLamination = false;
                foreach ($rowDetail->all_finishing_name as $option) {
                    if (
                        in_array((int) $option->id, \App\Constants\FoldingFinishingIds::LAMINATION_FINISHES, true)
                        || stripos((string) $option->name, 'lamination') !== false
                    ) {
                        $hasLamination = true;
                        break;
                    }
                }
                if ($hasLamination) {
                    $runId = \App\Constants\FoldingFinishingIds::Lamination_Running_Pricing;
                    $runPrice = \App\FinishingSourcePrice::where('finishing_id', $runId)
                        ->where('type', 'finishes')
                        ->where('country_source_id', $countryId)
                        ->where('machine_id', $machine->id)
                        ->first();
                    $rate = (float) ($runPrice->running_meter_price ?? 0);
                    $runStartup = (float) ($runPrice->startup_price ?? 0);
                    $runName = \App\FinishingOption::where('id', $runId)->value('name') ?: 'Lamination Running Pricing';
                    if ($runStartup > 0) {
                        // Startup is charged once per project, same as the other finishes.
                        $projectExtra += $runStartup;
                        $projectRows[] = ['norration' => trim((string) $runName) . ' / Startup', 'qty' => 1, 'unit' => 'unit', 'cost' => $runStartup, 'total' => round($runStartup, 3)];
                        if (!isset($runningStartups[$runId])) {
                            $runningStartups[$runId] = ['name' => trim((string) $runName), 'rate' => $runStartup, 'count' => 0, 'total' => 0, 'logs' => ''];
                        }
                        $runningStartups[$runId]['count']++;
                        $runningStartups[$runId]['total'] += $runStartup;
                        $runningStartups[$runId]['logs'] .= ($runningStartups[$runId]['logs'] ? "\n" : '') . 'Project ' . $orderNo . ': startup ' . $runStartup;
                    }
                    if ($rate > 0) {
                        $line = round($project['running_meter'] * $rate, 3);
                        $projectExtra += $line;
                        $projectRows[] = ['norration' => trim((string) $runName), 'qty' => (float) $project['running_meter'], 'unit' => 'meter', 'cost' => $rate, 'total' => $line];
                        if (!isset($finishRunning[$runId])) {
                            $finishRunning[$runId] = ['name' => trim((string) $runName), 'rate' => $rate, 'meter' => 0, 'total' => 0, 'logs' => ''];
                        }
                        $finishRunning[$runId]['meter'] += $project['running_meter'];
                        $finishRunning[$runId]['total'] += $line;
                        $finishRunning[$runId]['logs'] .= ($finishRunning[$runId]['logs'] ? "\n" : '') . 'Project ' . $orderNo . ': ' . $project['running_meter'] . ' running meter x ' . $rate . ' = ' . $line;
                    }
                }
            }
            if ($machine && $countryId && $project['click'] > 0) {
                foreach ($rowDetail->all_finishing_name as $option) {
                    $finishName = trim((string) $option->name);
                    $isWhite = preg_match('/\bwhite\b/i', $finishName) && stripos($finishName, 'board') === false && stripos($finishName, 'card') === false;
                    $isCmyk = stripos($finishName, 'CMYK') !== false;
                    $isPanton = stripos($finishName, 'Panton') !== false;
                    if (!$isWhite && !$isCmyk && !$isPanton) {
                        continue;
                    }
                    $price = $option->finishing_source_prices
                        ->where('country_source_id', $countryId)
                        ->where('machine_id', $machine->id)
                        ->first();
                    $rate = (float) ($price->click_price ?? 0);
                    if ($rate <= 0) {
                        continue;
                    }
                    $colors = 1;
                    if ($isPanton) {
                        $colors = (int) ($rowDetail->color ?? $rowDetail->no_of_color ?? 1);
                        if ($colors < 1) {
                            $colors = 1;
                        }
                    }
                    $clicks = $project['click'] * $colors;
                    $line = round($clicks * $rate, 3);
                    $projectExtra += $line;
                    $projectRows[] = ['norration' => $finishName . ' / Click', 'qty' => $clicks, 'unit' => 'click', 'cost' => $rate, 'total' => $line];
                    if (!isset($finishClicks[$option->id])) {
                        $finishClicks[$option->id] = ['name' => $finishName, 'rate' => $rate, 'clicks' => 0, 'total' => 0, 'logs' => ''];
                    }
                    $finishClicks[$option->id]['clicks'] += $clicks;
                    $finishClicks[$option->id]['total'] += $line;
                    $colorLog = $colors > 1 ? $project['click'] . ' click x ' . $colors . ' color x ' . $rate : $clicks . ' click x ' . $rate;
                    $finishClicks[$option->id]['logs'] .= ($finishClicks[$option->id]['logs'] ? "\n" : '') . 'Project ' . $orderNo . ': ' . $colorLog . ' = ' . $line;
                }
            }
            // Per-Punch Cost (blister only, product 47): blister count (ct) x ups on die x 2 halves,
            // times the Per-Punch Cost finish price set for this machine.
            if ($machine && (int) ($rowDetail->image ?? 0) === 47) {
                $ct = (int) ($rowDetail->blister_count ?? 0);
                if ($ct < 1 && preg_match('/(\d+)\s*ct/i', (string) ($rowDetail->job_name ?? ''), $ctMatch)) {
                    $ct = (int) $ctMatch[1];
                }
                $dieUps = (int) ($project['ups'] ?? 0);
                if ($ct > 0 && $dieUps > 0) {
                    if ($punchFinish === null) {
                        $punchFinish = \App\FinishingOption::where('name', 'like', '%per%punch%')->first()
                            ?: (\App\FinishingOption::where('name', 'like', '%punch%')->first() ?: false);
                    }
                    $punchPrice = null;
                    if ($punchFinish) {
                        $punchQuery = \App\FinishingSourcePrice::where('finishing_id', $punchFinish->id)
                            ->where('machine_id', $machine->id);
                        $punchPrice = (clone $punchQuery)->where('country_source_id', $countryId)->first() ?: $punchQuery->first();
                    }
                    $punchRate = (float) ($punchPrice->unit_price ?? 0);
                    if ($punchRate <= 0) {
                        $punchRate = (float) ($punchPrice->sheet_price ?? 0);
                    }
                    if ($punchRate <= 0) {
                        $punchRate = (float) ($punchPrice->sqm_price ?? 0);
                    }
                    if ($punchRate > 0) {
                        $punchQty = $ct * $dieUps * 2;
                        $line = round($punchQty * $punchRate, 3);
                        $projectExtra += $line;
                        $punchName = trim((string) $punchFinish->name);
                        $projectRows[] = ['norration' => $punchName, 'qty' => $punchQty, 'unit' => 'punch', 'cost' => $punchRate, 'total' => $line];
                        if (!isset($punchCosts[$punchFinish->id])) {
                            $punchCosts[$punchFinish->id] = ['name' => $punchName, 'rate' => $punchRate, 'qty' => 0, 'total' => 0, 'logs' => ''];
                        }
                        $punchCosts[$punchFinish->id]['qty'] += $punchQty;
                        $punchCosts[$punchFinish->id]['total'] += $line;
                        $punchCosts[$punchFinish->id]['logs'] .= ($punchCosts[$punchFinish->id]['logs'] ? "\n" : '') . 'Project ' . $orderNo . ': ' . $ct . ' ct x ' . $dieUps . ' ups x 2 = ' . $punchQty . ' punch x ' . $punchRate . ' = ' . $line;
                    }
                }
            }
            $projects[$orderNo]['extra'] = $projectExtra;
            $projects[$orderNo]['rows'] = $projectRows;
        }
        foreach (array_merge(array_values($materialSqm), array_values($finishSqm)) as $item) {
            $sqmCosts[] = [
                'norration' => $item['name'] . ' / Sqm',
                'qty' => $item['sqm'],
                'unit' => 'sqm',
                'cost' => $item['rate'],
                'total' => round($item['total'], 3),
                'logs' => $item['logs'],
            ];
        }
        foreach ($finishStartups as $item) {
            $sqmCosts[] = [
                'norration' => $item['name'] . ' / Startup',
                'qty' => $item['count'],
                'unit' => 'unit',
                'cost' => $item['rate'],
                'total' => round($item['total'], 3),
                'logs' => $item['logs'],
            ];
        }
        foreach ($punchCosts as $item) {
            $sqmCosts[] = [
                'norration' => $item['name'],
                'qty' => $item['qty'],
                'unit' => 'punch',
                'cost' => $item['rate'],
                'total' => round($item['total'], 3),
                'logs' => $item['logs'],
            ];
        }
        foreach ($finishRunning as $item) {
            $runningCosts[] = [
                'norration' => $item['name'],
                'qty' => $item['meter'],
                'unit' => 'meter',
                'cost' => $item['rate'],
                'total' => round($item['total'], 3),
                'logs' => $item['logs'],
            ];
        }
        foreach ($runningStartups as $item) {
            $runningCosts[] = [
                'norration' => $item['name'] . ' / Startup',
                'qty' => $item['count'],
                'unit' => 'unit',
                'cost' => $item['rate'],
                'total' => round($item['total'], 3),
                'logs' => $item['logs'],
            ];
        }
        foreach ($finishClicks as $item) {
            $clickCosts[] = [
                'norration' => $item['name'] . ' / Click',
                'qty' => $item['clicks'],
                'unit' => 'click',
                'cost' => $item['rate'],
                'total' => round($item['total'], 3),
                'logs' => $item['logs'],
            ];
        }

        return [
            'layouts' => $layouts,
            'totals' => $totals,
            'printing_labour' => $labour,
            'sqm_costs' => $sqmCosts,
            'running_costs' => $runningCosts,
            'click_costs' => $clickCosts,
            'projects' => $projects,
        ];
    }
}

if (!function_exists('machine29_apply_plan')) {
    /**
     * Machine 29 only. Puts the separate plan cost onto the plan used by best-plan pricing.
     *
     * @return array{0: array, 1: float}
     */
    function machine29_apply_plan($plan, array $summary, float $finaltotal): array
    {
        if ((int) ($plan->xml_machine->id ?? $plan->machine_id ?? 0) !== 29) {
            return [$summary, $finaltotal];
        }

        $startupIncluded = [];
        $startupRows = [];
        $shareRows = [];
        $startupOnce = [];
        $startupFinishes = [];
        $countedNames = [];
        $dieStartups = [];
        $isDieStartup = function ($finishName) {
            $name = strtolower((string) $finishName);
            return strpos($name, 'die making') !== false || strpos($name, 'die cutting') !== false;
        };
        $addStartupRow = function ($orderNo, $finishName, $qty, $rate, $total) use (&$startupRows) {
            $label = $finishName . ' / Startup';
            foreach ($startupRows[$orderNo] ?? [] as $idx => $existing) {
                if (strcasecmp($existing['norration'], $label) !== 0) {
                    continue;
                }
                $startupRows[$orderNo][$idx]['qty'] = round((float) $existing['qty'] + $qty, 4);
                $startupRows[$orderNo][$idx]['total'] = round((float) $existing['total'] + $total, 3);
                return;
            }
            $startupRows[$orderNo][] = [
                'norration' => $label,
                'qty' => round($qty, 4),
                'unit' => 'unit',
                'cost' => $rate,
                'total' => round($total, 3),
            ];
        };
        foreach ($plan->layouts as $layout) {
            $areas = [];
            foreach ($layout->placedObjects as $object) {
                $orderNo = $object->order_no;
                $areas[$orderNo] = ($areas[$orderNo] ?? 0) + (float) $object->AreaUsage;
            }
            // Each product's own share (by area usage) of this layout's material and finishes,
            // so the product table lists every line instead of one lump.
            $layoutMaterial = $layout->material ?? null;
            foreach ($areas as $orderNo => $area) {
                $share = $area / 100;
                if ($share <= 0) {
                    continue;
                }
                $materialCost = (float) ($layout->material_cost ?? 0);
                if ($layoutMaterial && $materialCost > 0) {
                    $matName = trim((string) ($layoutMaterial->product_name ?? $layoutMaterial->name ?? 'Material'));
                    $matSheetCost = (float) ($layoutMaterial->sheet_cost ?? 0);
                    $matLine = $materialCost * $share;
                    $matKey = 'material|' . $matName;
                    if (!isset($shareRows[$orderNo][$matKey])) {
                        $shareRows[$orderNo][$matKey] = ['norration' => $matName, 'qty' => 0, 'unit' => 'sheet', 'cost' => $matSheetCost, 'total' => 0, 'tag' => 'material'];
                    }
                    $shareRows[$orderNo][$matKey]['qty'] += $matSheetCost > 0 ? ($matLine / $matSheetCost) : 0;
                    $shareRows[$orderNo][$matKey]['total'] += $matLine;
                }
                foreach (($layout->calculate_new_values ?? []) as $finish) {
                    $lineTotal = (float) ($finish['totalCost'] ?? 0) * $share;
                    $finishName = trim((string) ($finish['name'] ?? ''));
                    if ($lineTotal <= 0 || $finishName === '' || stripos($finishName, 'CIP') !== false) {
                        continue;
                    }
                    $bySheet = (float) ($finish['sheet_cost'] ?? 0) > 0;
                    $finishKey = 'finish|' . $finishName;
                    if (!isset($shareRows[$orderNo][$finishKey])) {
                        $shareRows[$orderNo][$finishKey] = [
                            'norration' => $finishName,
                            'qty' => 0,
                            'unit' => $bySheet ? 'sheet' : 'unit',
                            'cost' => $bySheet ? (float) $finish['sheet_cost'] : (float) ($finish['unit_cost'] ?? 0),
                            'total' => 0,
                        ];
                    }
                    $shareRows[$orderNo][$finishKey]['qty'] += ($bySheet ? (float) ($finish['no_of_sheet'] ?? 0) : (float) ($finish['unit_qty'] ?? 0)) * $share;
                    $shareRows[$orderNo][$finishKey]['total'] += $lineTotal;
                }
            }
            foreach (($layout->calculate_new_values ?? []) as $finish) {
                $charged = (float) ($finish['startup_cost'] ?? 0);
                $times = (float) ($finish['samedie'] ?? 0);
                $finishName = trim((string) ($finish['name'] ?? ''));
                if ($charged <= 0 || $times <= 0 || $finishName === '' || stripos($finishName, 'CIP') !== false) {
                    continue;
                }
                $rate = $charged / $times;
                if ($isDieStartup($finishName)) {
                    // Already in the layout total, once per same die. Do not charge it again per project.
                    $countedNames[strtolower($finishName)] = true;
                    foreach ($areas as $orderNo => $area) {
                        $share = $area / 100;
                        if ($share <= 0) {
                            continue;
                        }
                        $addStartupRow($orderNo, $finishName, $times * $share, $rate, $charged * $share);
                    }
                    continue;
                }
                if (!isset($startupFinishes[$finishName])) {
                    $startupFinishes[$finishName] = ['rate' => $rate, 'orders' => [], 'missing' => false];
                }
                $startupFinishes[$finishName]['missing'] = false;
                $countedNames[strtolower($finishName)] = true;
                foreach ($areas as $orderNo => $area) {
                    $share = $area / 100;
                    if ($share <= 0) {
                        continue;
                    }
                    $startupIncluded[$orderNo] = ($startupIncluded[$orderNo] ?? 0) + ($charged * $share);
                    $startupFinishes[$finishName]['orders'][$orderNo] = true;
                }
            }
            // Finishes priced only by sqm / running meter (Soft Touch on machine 29) have totalCost 0,
            // so order.php drops them from calculate_new_values and their startup was never charged.
            foreach (($layout->finishes ?? []) as $finish) {
                $charged = (float) ($finish['startup_cost'] ?? 0);
                $times = (float) ($finish['samedie'] ?? 0);
                $finishName = trim((string) ($finish['name'] ?? ''));
                if ($charged <= 0 || $times <= 0 || $finishName === '' || stripos($finishName, 'CIP') !== false) {
                    continue;
                }
                if ((float) ($finish['totalCost'] ?? 0) > 0 || isset($countedNames[strtolower($finishName)])) {
                    continue;
                }
                // Double Tape startup is added per project in machine29_plan (only projects that have it).
                if (stripos($finishName, 'double tape') !== false) {
                    continue;
                }
                $rate = $charged / $times;
                if ($isDieStartup($finishName)) {
                    if (!isset($dieStartups[$finishName])) {
                        $dieStartups[$finishName] = ['rate' => $rate, 'times' => 0, 'extra' => 0, 'shares' => []];
                    }
                    $dieStartups[$finishName]['times'] += $times;
                    $dieStartups[$finishName]['rate'] = $rate;
                    $dieStartups[$finishName]['extra'] += $charged;
                    $countedNames[strtolower($finishName)] = true;
                    foreach ($areas as $orderNo => $area) {
                        $share = $area / 100;
                        if ($share <= 0) {
                            continue;
                        }
                        $line = $charged * $share;
                        $dieStartups[$finishName]['shares'][$orderNo] = ($dieStartups[$finishName]['shares'][$orderNo] ?? 0) + $line;
                        $addStartupRow($orderNo, $finishName, $times * $share, $rate, $line);
                    }
                    continue;
                }
                if (!isset($startupFinishes[$finishName])) {
                    $startupFinishes[$finishName] = ['rate' => $rate, 'orders' => [], 'missing' => true];
                }
                foreach ($areas as $orderNo => $area) {
                    if ($area > 0) {
                        $startupFinishes[$finishName]['orders'][$orderNo] = true;
                    }
                }
            }
        }
        foreach ($startupFinishes as $finishName => $info) {
            foreach (array_keys($info['orders']) as $orderNo) {
                $startupOnce[$orderNo] = ($startupOnce[$orderNo] ?? 0) + $info['rate'];
                $startupRows[$orderNo][] = ['norration' => $finishName . ' / Startup', 'qty' => 1, 'unit' => 'unit', 'cost' => $info['rate'], 'total' => round($info['rate'], 3)];
            }
            $projectCount = count($info['orders']);
            if (!empty($info['missing'])) {
                $newTotal = round($info['rate'] * $projectCount, 3);
                if ($newTotal > 0) {
                    $summary[strtolower(str_replace(' ', '_', $finishName . '_startup'))] = [
                        'norration' => $finishName . ' / Startup',
                        'qty' => $projectCount,
                        'cost' => $info['rate'],
                        'unit' => 'unit',
                        'total' => $newTotal,
                    ];
                    $finaltotal += $newTotal;
                }
                continue;
            }
            foreach ($summary as $key => $row) {
                $name = trim((string) ($row['norration'] ?? ''));
                if (strcasecmp($name, $finishName . ' / Startup') !== 0) {
                    continue;
                }
                $oldTotal = (float) ($row['total'] ?? 0);
                $newTotal = round($info['rate'] * $projectCount, 3);
                $summary[$key]['qty'] = $projectCount;
                $summary[$key]['cost'] = $info['rate'];
                $summary[$key]['total'] = $newTotal;
                $summary[$key]['unit'] = 'unit';
                $finaltotal += $newTotal - $oldTotal;
            }
        }

        $dieExtraByOrder = [];
        foreach ($dieStartups as $finishName => $info) {
            $extra = (float) ($info['extra'] ?? 0);
            if ($extra <= 0) {
                continue;
            }
            $summary[strtolower(str_replace(' ', '_', $finishName . '_startup'))] = [
                'norration' => $finishName . ' / Startup',
                'qty' => $info['times'],
                'cost' => $info['rate'],
                'unit' => 'unit',
                'total' => round($extra, 3),
            ];
            $finaltotal += $extra;
            foreach ($info['shares'] as $orderNo => $amount) {
                $dieExtraByOrder[$orderNo] = ($dieExtraByOrder[$orderNo] ?? 0) + $amount;
            }
        }
        foreach ($summary as $key => $row) {
            $name = strtolower(trim((string) ($row['norration'] ?? '')));
            if (strpos($name, 'die making / startup') === false && strpos($name, 'die cutting / startup') === false) {
                continue;
            }
            $qty = (float) ($row['qty'] ?? 0);
            if ($qty > 0) {
                $summary[$key]['cost'] = round(((float) ($row['total'] ?? 0)) / $qty, 4);
                $summary[$key]['unit'] = 'unit';
            }
        }

        $machine29 = machine29_plan($plan);
        $machine29['startup_rows'] = $startupRows;
        $machine29['share_rows'] = array_map('array_values', $shareRows);
        $plan->machine29 = $machine29;
        $head = [];
        $extra = (float) ($machine29['printing_labour']['total'] ?? 0);
        if ($extra > 0) {
            $head['printing_labour'] = $machine29['printing_labour'];
            $finaltotal += $extra;
        }
        // Order: Printing Labour, Lamination Running Pricing (+ its startup), then the rest.
        foreach ($machine29['running_costs'] as $runIndex => $runRow) {
            $head['running_' . $runIndex] = $runRow;
            $runTotal = (float) $runRow['total'];
            $finaltotal += $runTotal;
            $extra += $runTotal;
        }
        // Click rows (CMYK, White, Panton) come before the sqm rows (3D Raised Spot UV etc).
        foreach ($machine29['click_costs'] as $clickIndex => $clickRow) {
            $head['click_' . $clickIndex] = $clickRow;
            $clickTotal = (float) $clickRow['total'];
            $finaltotal += $clickTotal;
            $extra += $clickTotal;
        }
        foreach ($machine29['sqm_costs'] as $sqmIndex => $sqmRow) {
            $head['sqm_' . $sqmIndex] = $sqmRow;
            $sqmTotal = (float) $sqmRow['total'];
            $finaltotal += $sqmTotal;
            $extra += $sqmTotal;
        }
        if ($head) {
            $summary = $head + $summary;
        }
        $components = $plan->components ?? [];
        $startupNet = 0;
        foreach ($components as $orderNo => $row) {
            $add = (float) ($machine29['projects'][$orderNo]['extra'] ?? 0);
            $startupChange = (float) ($startupOnce[$orderNo] ?? 0) - (float) ($startupIncluded[$orderNo] ?? 0);
            $startupNet += $startupChange;
            $components[$orderNo]['total'] = (float) ($row['total'] ?? 0) + $add + $startupChange + (float) ($dieExtraByOrder[$orderNo] ?? 0);
        }
        $plan->components = $components;
        $plan->total_cost = (float) $plan->total_cost + $extra + $startupNet;

        $miscTotal = 0.0;
        foreach ($components as $orderNo => $row) {
            $base = (float) ($row['total'] ?? 0);
            $misc = round($base * 0.10, 3);
            $components[$orderNo]['misc'] = $misc;
            $components[$orderNo]['total'] = $base + $misc;
            $miscTotal += $misc;
        }
        $plan->components = $components;
        $plan->total_cost = (float) $plan->total_cost + $miscTotal;
        $plan->shipment_price = ((float) $plan->total_cost) / 10;
        if ($miscTotal > 0) {
            $summary['misc'] = [
                'norration' => 'Misc Charge',
                'qty' => 1,
                'unit' => 'unit',
                'cost' => round($miscTotal, 3),
                'total' => round($miscTotal, 3),
            ];
            $finaltotal += $miscTotal;
        }

        // Labels only. Lamination rows are the primary material, the board is the secondary material.
        $laminationNames = \App\FinishingOption::whereIn('id', \App\Constants\FoldingFinishingIds::LAMINATION_FINISHES)
            ->pluck('name')->map(function ($n) {
                return strtolower(trim((string) $n));
            })->filter()->values()->all();
        // "Lamination Running Pricing" rows (running and startup) get no label.
        $runningPricingName = strtolower(trim((string) \App\FinishingOption::where('id', \App\Constants\FoldingFinishingIds::Lamination_Running_Pricing)->value('name')));
        if ($runningPricingName === '') {
            $runningPricingName = 'lamination running pricing';
        }
        $materialNames = [];
        foreach (($plan->plan_materials ?? []) as $planMaterial) {
            $planMaterial = (array) $planMaterial;
            if (!empty($planMaterial['name'])) {
                $materialNames[] = strtolower(trim((string) $planMaterial['name']));
            }
        }
        foreach ($summary as $key => $row) {
            $narration = trim((string) ($row['norration'] ?? ''));
            if ($narration === '' || stripos($narration, 'Material)') !== false) {
                continue;
            }
            $base = strtolower(trim(explode(' / ', $narration)[0]));
            if ($base === $runningPricingName) {
                continue;
            }
            if (in_array($base, $laminationNames, true) || stripos($base, 'lamination') !== false) {
                $summary[$key]['norration'] = $narration . ' (Primary Material)';
            } elseif (in_array($base, $materialNames, true)) {
                $summary[$key]['norration'] = $narration . ' (Secondary Material)';
            }
        }

        // Order: Printing, Lamination, Primary Material, Secondary Material, UV, Die Making,
        // Die Cutting, Per-Punch Cost, Auto Bottom, Double Tape, then everything else.
        $summary = machine29_sort_rows($summary);

        return [$summary, $finaltotal];
    }
}

if (!function_exists('machine29_row_rank')) {
    /**
     * Position of a cost row in the machine 29 breakdown.
     * 1 printing, 2 lamination, 3 primary material, 4 secondary material, 5 uv, 6 die making,
     * 7 die cutting, 8 per-punch cost, 9 auto bottom, 10 double tape, 11 anything else, 12 misc.
     */
    function machine29_row_rank(string $narration, string $tag = ''): int
    {
        static $laminationNames = null;
        static $runningName = null;
        if ($laminationNames === null) {
            $laminationNames = \App\FinishingOption::whereIn('id', \App\Constants\FoldingFinishingIds::LAMINATION_FINISHES)
                ->pluck('name')->map(function ($n) {
                    return strtolower(trim((string) $n));
                })->filter()->values()->all();
            $runningName = strtolower(trim((string) \App\FinishingOption::where('id', \App\Constants\FoldingFinishingIds::Lamination_Running_Pricing)->value('name')));
        }
        $text = strtolower(trim($narration));
        $base = trim(explode(' / ', $text)[0]);
        $base = trim(preg_replace('/\s*\((primary|secondary) material\)\s*$/', '', $base));

        if ($tag === 'material' || substr($text, -strlen('(secondary material)')) === '(secondary material)') {
            return 4;
        }
        if (substr($text, -strlen('(primary material)')) === '(primary material)') {
            return 3;
        }
        if ($base === 'printing labour' || strpos($base, 'cmyk') !== false || strpos($base, 'panton') !== false
            || (preg_match('/\bwhite\b/', $base) && strpos($base, 'board') === false && strpos($base, 'card') === false)
            || substr($text, -strlen('/ click')) === '/ click') {
            return 1;
        }
        if (($runningName !== '' && $base === $runningName) || strpos($base, 'running pric') !== false) {
            return 2;
        }
        if (in_array($base, $laminationNames, true) || strpos($base, 'lamination') !== false) {
            return 3;
        }
        if (preg_match('/\buv\b/', $base)) {
            return 5;
        }
        if (strpos($base, 'die making') !== false) {
            return 6;
        }
        if (strpos($base, 'die cutting') !== false) {
            return 7;
        }
        if (strpos($base, 'punch') !== false) {
            return 8;
        }
        if (strpos($base, 'auto bottom') !== false) {
            return 9;
        }
        if (strpos($base, 'double tape') !== false) {
            return 10;
        }
        if (strpos($base, 'misc charge') !== false) {
            return 12;
        }
        return 11;
    }
}

if (!function_exists('machine29_sort_rows')) {
    /**
     * Sorts cost rows in the machine 29 order. A finish and its "/ Startup" row stay together.
     * Keys are kept. Rows with 'tag' => 'material' are secondary material.
     */
    function machine29_sort_rows(array $rows, bool $label = false): array
    {
        $meta = [];
        $firstSeen = [];
        $index = 0;
        foreach ($rows as $key => $row) {
            $narration = trim((string) ($row['norration'] ?? ''));
            $tag = (string) ($row['tag'] ?? '');
            $rank = machine29_row_rank($narration, $tag);
            if ($label && $rank === 3 && stripos($narration, 'Material)') === false) {
                $rows[$key]['norration'] = $narration . ' (Primary Material)';
            } elseif ($label && $rank === 4 && stripos($narration, 'Material)') === false) {
                $rows[$key]['norration'] = $narration . ' (Secondary Material)';
            }
            $base = strtolower(trim(explode(' / ', $narration)[0]));
            $base = trim(preg_replace('/\s*\((primary|secondary) material\)\s*$/', '', $base));
            $seenKey = $rank . '|' . $base;
            if (!isset($firstSeen[$seenKey])) {
                $firstSeen[$seenKey] = $index;
            }
            $first = $base === 'printing labour' ? -1 : $firstSeen[$seenKey];
            $isStartup = stripos($narration, '/ startup') !== false ? 1 : 0;
            $meta[$key] = [$rank, $first, $isStartup, $index];
            $index++;
        }
        uksort($rows, function ($a, $b) use ($meta) {
            return $meta[$a] <=> $meta[$b];
        });
        return $rows;
    }
}

if (!function_exists('machine29_best_shipment')) {
    /**
     * Best plan calls this. Machine 29 shipment is 10% of the product total.
     */
    function machine29_best_shipment($plan, float $productTotal, float $fallback): float
    {
        if ((int) ($plan->machine_id ?? $plan->xml_machine->id ?? 0) === 29) {
            return $productTotal / 10;
        }

        return $fallback;
    }
}

if (!function_exists('ensureOrderShipmentAddress')) {
    /**
     * Make sure an order/shipping_id pair exists in order_shipment_addresses.
     * Does not remove other addresses for the order.
     */
    function ensureOrderShipmentAddress(int $orderId, int $shipmentId): void
    {
        if ($orderId < 1 || $shipmentId < 1) {
            return;
        }


        $exists = DB::table('order_shipment_addresses')
            ->where('order_id', $orderId)
            ->where('shipment_id', $shipmentId)
            ->exists();

        if ($exists) {
            return;
        }

        DB::table('order_shipment_addresses')->insert([
            'order_id' => $orderId,
            'shipment_id' => $shipmentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

if (!function_exists('replaceOrderShipmentAddress')) {
    /**
     * When primary shipping_id is changed: drop the old pivot row, then ensure the new one.
     */
    function replaceOrderShipmentAddress(int $orderId, int $newShipmentId, ?int $oldShipmentId = null): void
    {
        if ($orderId < 1 || $newShipmentId < 1) {
            return;
        }

        $oldShipmentId = (int) $oldShipmentId;
        if ($oldShipmentId > 0 && $oldShipmentId !== $newShipmentId) {
            DB::table('order_shipment_addresses')
                ->where('order_id', $orderId)
                ->where('shipment_id', $oldShipmentId)
                ->delete();
        }

        ensureOrderShipmentAddress($orderId, $newShipmentId);
    }
}

