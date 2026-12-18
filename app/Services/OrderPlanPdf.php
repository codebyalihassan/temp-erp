<?php

namespace App\Services;

use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLatestDetails;
use App\MylorPlan;
use App\ProjectCalculation;
use App\XmlMachine;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Throwable;

class OrderPlanPdf
{
    /**
     * Folding cartons: ColorWing plan when the order went to ColorWing, otherwise the selected plan.
     * Mylar bags: only the Cw - Digital plan. Other mylar machines are not sent.
     *
     * @return array{binary:string,filename:string,caption:string}|array{message:string}|null
     */
    public function make(UsCustomerOrder $order, bool $hidePricing = false): ?array
    {
        set_time_limit(180);

        $detail = $this->queryDetail($order);
        if (! $detail) {
            return null;
        }

        $tier = $this->selectedTier($order, $detail);
        $colorwing = $this->wentToColorwing($order, $detail, $tier);
        $type = (int) $detail->type;

        if ($type === 2) {
            return $this->mylarPlan($order, $detail, $tier, $hidePricing);
        }
        if ($type === 1) {
            return $this->foldingPlan($order, $detail, $tier, $colorwing);
        }

        return null;
    }

    private function queryDetail(UsCustomerOrder $order): ?UsCustomerOrderLatestDetails
    {
        $order->loadMissing('inv_detail');
        $invoiceDetail = $order->inv_detail;
        $detail = null;

        if ($invoiceDetail && (int) $invoiceDetail->query_detail_id > 0) {
            $detail = UsCustomerOrderLatestDetails::find((int) $invoiceDetail->query_detail_id);
        }
        if (! $detail && $invoiceDetail) {
            $detail = $invoiceDetail->query_detail;
        }
        if (! $detail) {
            $order->loadMissing('queryDetail');
            $detail = $order->queryDetail;
        }
        if ($detail) {
            $detail->setAppends([]);
        }

        return $detail;
    }

    private function selectedTier(UsCustomerOrder $order, UsCustomerOrderLatestDetails $detail): int
    {
        $tier = (int) (optional($order->inv_detail)->selectedtier ?? 0);
        if ($tier >= 1 && $tier <= 3) {
            return $tier;
        }

        $qty = (int) (optional($order->inv_detail)->unit_quantity ?? 0);
        if ($qty > 0) {
            for ($candidate = 1; $candidate <= 3; $candidate++) {
                $decoded = json_decode($detail->{'sku_qty' . $candidate} ?? 'null', true);
                if (is_array($decoded) && (int) array_sum($decoded) === $qty) {
                    return $candidate;
                }
            }
        }

        $selected = json_decode($detail->selected_tier ?? 'null', true);
        if (is_array($selected)) {
            foreach ($selected as $candidate) {
                $candidate = (int) $candidate;
                if ($candidate >= 1 && $candidate <= 3) {
                    return $candidate;
                }
            }
        }

        return 1;
    }

    public function isColorwing(UsCustomerOrder $order): bool
    {
        if (! empty($order->color_wing_order_id)) {
            return true;
        }

        $detail = $this->queryDetail($order);
        if ($detail) {
            return $this->wentToColorwing($order, $detail, $this->selectedTier($order, $detail));
        }

        $order->loadMissing('facility');
        $facilityName = strtolower((string) optional($order->facility)->name);

        return (int) ($order->facility_id ?? 0) === 3
            || ($facilityName !== '' && (str_contains($facilityName, 'colorwing') || str_contains($facilityName, 'color wing')))
            || strtolower(trim((string) ($order->secondary_facility ?? ''))) === 'colorwing';
    }

    private function wentToColorwing(UsCustomerOrder $order, UsCustomerOrderLatestDetails $detail, int $tier): bool
    {
        if (! empty($order->color_wing_order_id)) {
            return true;
        }
        $order->loadMissing('facility');
        $facilityName = strtolower((string) optional($order->facility)->name);
        if ((int) ($order->facility_id ?? 0) === 3
            || ($facilityName !== '' && (str_contains($facilityName, 'colorwing') || str_contains($facilityName, 'color wing')))) {
            return true;
        }
        if (strtolower(trim((string) ($order->secondary_facility ?? ''))) === 'colorwing') {
            return true;
        }

        $facilities = $this->jsonList($detail->secondary_facilities ?? null);
        if (strtolower((string) ($facilities[$tier - 1] ?? '')) === 'colorwing') {
            return true;
        }

        $planName = $this->selectedPlanMethod($order, $detail, $tier);

        return $planName !== '' && stripos($planName, 'colorwing') !== false;
    }

    private function selectedPlanMethod(UsCustomerOrder $order, UsCustomerOrderLatestDetails $detail, int $tier): string
    {
        $plans = $this->jsonList($detail->plans ?? null);
        $name = trim((string) ($plans[$tier - 1] ?? ''));
        if ($name !== '') {
            return $name;
        }

        return trim((string) (optional($order->inv_detail)->plan_name ?? ''));
    }

    /**
     * @return array<int, mixed>
     */
    private function jsonList($value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        $decoded = json_decode((string) $value, true);
        if (! is_array($decoded)) {
            return [];
        }

        return array_values($decoded);
    }

    /**
     * @return array{binary:string,filename:string,caption:string}|array{message:string}|null
     */
    private function foldingPlan(UsCustomerOrder $order, UsCustomerOrderLatestDetails $detail, int $tier, bool $colorwing): ?array
    {
        $queryId = (int) $detail->us_customer_order_id;
        if ($queryId < 1) {
            return ['message' => 'Print plan not found for this order.'];
        }

        $method = $this->selectedPlanMethod($order, $detail, $tier);
        $plan = null;
        if ($colorwing && stripos($method, 'colorwing') !== false) {
            $plan = $this->selectedFoldingPlan($queryId, $tier, $method);
        }
        if (! $plan) {
            $plan = $colorwing
                ? $this->colorwingFoldingPlan($queryId, $tier)
                : $this->selectedFoldingPlan($queryId, $tier, $method);
        }

        if (! $plan) {
            if (! $colorwing && $method === '') {
                return null;
            }

            return ['message' => $colorwing
                ? 'ColorWing plan not found for this order.'
                : 'Selected plan not found for this order.'];
        }

        $priced = $this->priceFoldingPlan($plan);
        if (! $priced) {
            return ['message' => 'Print plan could not be prepared.'];
        }

        $machineId = (int) ($priced->xml_machine->id ?? $priced->machine_id ?? 0);
        $view = $machineId === 29
            ? 'vendor.voyager.us_customer_order_leatest.query.machine29-plan'
            : 'vendor.voyager.us_customer_order_leatest.query.plan1';
        $html = view($view, ['plan' => $priced, 'roundPlanMoney' => true])->render();
        $binary = $this->htmlToPdf($html);
        if ($binary === null) {
            return ['message' => 'Print plan could not be prepared.'];
        }

        $label = $colorwing ? 'ColorWing' : (string) ($priced->plan_method ?: 'Plan');
        $ref = $this->orderNumber($order);

        return [
            'binary' => $binary,
            'filename' => $this->fileName($label, $ref),
            'caption' => trim($label . ' plan ' . $ref),
        ];
    }

    private function colorwingFoldingPlan(int $queryId, int $tier): ?ProjectCalculation
    {
        $plans = $this->foldingPlanQuery($queryId, $tier)
            ->where(function ($query) {
                $query->where('machine_id', 29)
                    ->orWhere('plan_method', 'like', '%colorwing%');
            })
            ->where(function ($query) {
                $query->whereNull('processing_type')
                    ->orWhere('processing_type', '!=', 291);
            })
            ->orderByDesc('id')
            ->get();

        return $plans->first(function ($plan) {
            return (int) $plan->machine_id === 29 && str_contains((string) $plan->plan_method, '_individual');
        }) ?? $plans->first(function ($plan) {
            return (int) $plan->machine_id === 29;
        }) ?? $plans->first();
    }

    private function selectedFoldingPlan(int $queryId, int $tier, string $method): ?ProjectCalculation
    {
        if ($method === '') {
            return null;
        }

        $plain = preg_replace('/_individual$/', '', $method) ?: $method;

        return $this->foldingPlanQuery($queryId, $tier)
            ->where(function ($query) use ($method, $plain) {
                $query->where('plan_method', $method)
                    ->orWhere('plan_method', $method . '_individual')
                    ->orWhere('plan_method', $plain)
                    ->orWhere('plan_method', $plain . '_individual');
            })
            ->orderByDesc('id')
            ->first();
    }

    private function foldingPlanQuery(int $queryId, int $tier)
    {
        $base = function () use ($queryId, $tier) {
            return ProjectCalculation::query()
                ->where('query_id', $queryId)
                ->where('tier', $tier);
        };
        if ($base()->where('active', 1)->exists()) {
            return $base()->where('active', 1);
        }

        return $base();
    }

    private function priceFoldingPlan(ProjectCalculation $plan): ?ProjectCalculation
    {
        $plans = ProjectCalculation::query()
            ->where('id', $plan->id)
            ->with(['xml_machine', 'layouts', 'plan', 'quote'])
            ->get();
        if ($plans->isEmpty()) {
            return null;
        }

        $pricer = new class {
            use \App\Traits\order;
        };
        $pricer->calculatePriceByLayout($plans);
        $priced = $plans->first();
        if (! $priced || ! isset($priced->summary)) {
            return null;
        }

        return $priced;
    }

    /**
     * WhatsApp bot sends only the Cw - Digital plan for mylar bags.
     * MylorMachine and every other mylar plan are skipped.
     *
     * @return array{binary:string,filename:string,caption:string}|null
     */
    private function mylarPlan(UsCustomerOrder $order, UsCustomerOrderLatestDetails $detail, int $tier, bool $hidePricing = false): ?array
    {
        $queryId = (int) $detail->us_customer_order_id;
        $machine = $this->cwDigitalMachine();
        if (! $machine) {
            return null;
        }

        $with = [
            'layouts.layout_details',
            'machine_name',
            'details.usOrderdelImg',
            'details.all_finishing',
            'details.material',
            'main_query.order_Detail',
        ];
        $plan = MylorPlan::with($with)
            ->where('query_id', $queryId)
            ->where('query_detail_id', $detail->id)
            ->where('tier', $tier)
            ->where('machine', $machine->id)
            ->orderByDesc('id')
            ->first();

        if (! $plan) {
            return null;
        }

        $pricingData = [];
        if (! $hidePricing) {
            try {
                $pricingData = app(MylorBagForUsaPricing::class)->CalculateMylorPlanPrice($plan, []);
            } catch (Throwable $e) {
                Log::channel('whatsapp-webhook')->warning('Mylar plan price skipped', [
                    'plan_id' => $plan->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $roundPlanMoney = true;
        $pdf = Pdf::loadView(
            'vendor.voyager.us_customer_order_leatest.query.mylar-plan-pdf',
            compact('plan', 'pricingData', 'roundPlanMoney', 'hidePricing')
        )->setPaper('a4', 'portrait')->setOptions([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'DejaVu Sans',
        ]);

        $ref = $this->orderNumber($order);
        $label = 'Cw - Digital';

        return [
            'binary' => $pdf->output(),
            'filename' => $this->fileName($label, $ref),
            'caption' => trim($label . ' plan ' . $ref),
        ];
    }

    /**
     * The mylar bag order's Cw - Digital plan (selected tier), or null when it has none.
     */
    public function cwDigitalPlan(UsCustomerOrder $order): ?MylorPlan
    {
        $detail = $this->queryDetail($order);
        if (! $detail || (int) $detail->type !== 2) {
            return null;
        }
        $machine = $this->cwDigitalMachine();
        if (! $machine) {
            return null;
        }

        return MylorPlan::where('query_id', (int) $detail->us_customer_order_id)
            ->where('query_detail_id', $detail->id)
            ->where('tier', $this->selectedTier($order, $detail))
            ->where('machine', $machine->id)
            ->orderByDesc('id')
            ->first();
    }

    private function cwDigitalMachine(): ?XmlMachine
    {
        $machine = XmlMachine::where('name', 'Cw - Digital')->orderByDesc('status')->first();
        if ($machine) {
            return $machine;
        }

        return XmlMachine::where('id', 17)->first()
            ?: XmlMachine::where('name', 'like', '%digital%')->where('name', 'like', '%cw%')->orderByDesc('status')->first();
    }

    private function orderNumber(UsCustomerOrder $order): string
    {
        $number = $order->ref_order_id;
        if ($number !== null && $number !== '') {
            return (string) $number;
        }

        return (string) $order->id;
    }

    private function fileName(string $label, string $ref): string
    {
        $label = preg_replace('/_individual$/', '', trim($label)) ?: 'Plan';
        $label = str_replace('_', ' ', $label);
        $label = trim(preg_replace('/\s+/', ' ', $label) ?? '') ?: 'Plan';
        if (! preg_match('/[A-Z]/', $label)) {
            $label = ucwords($label);
        }
        $ref = trim($ref) !== '' ? trim($ref) : 'order';

        return $label . ' Plan ' . $ref . '.pdf';
    }

    private function htmlToPdf(string $html): ?string
    {
        $html = preg_replace('#<script[^>]+src=["\'][^"\']*html2pdf[^"\']*["\'][^>]*>\s*</script>#i', '', $html) ?? $html;
        $html = preg_replace(
            '#<head([^>]*)>#i',
            '<head$1><style>@page{size:A4 landscape;margin:6mm;}img.plan-layout-img{display:block !important;width:auto !important;max-width:100% !important;height:auto !important;max-height:155mm !important;object-fit:contain;margin:6px auto !important;}th,td{padding:2px 4px !important;line-height:1.15 !important;}h1{margin:2px 0 4px !important;font-size:16px !important;}h4{margin:0 !important;padding:3px 6px !important;}.table2{margin-top:4px !important;}</style>',
            $html,
            1
        ) ?? $html;
        $html = $this->embedImages($html);

        $dir = storage_path('app/whatsapp-docs');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $token = date('YmdHis') . '-' . bin2hex(random_bytes(4));
        $htmlFile = $dir . DIRECTORY_SEPARATOR . 'plan-' . $token . '.html';
        $pdfFile = $dir . DIRECTORY_SEPARATOR . 'plan-' . $token . '.pdf';
        file_put_contents($htmlFile, $html);

        try {
            $binary = $this->browserPdf($htmlFile, $pdfFile);
            if ($binary !== null) {
                return $binary;
            }

            $domHtml = str_replace(
                '<head>',
                '<head><style>.main-tables,.main-tables>div{display:block !important;width:100% !important;}img{display:block;max-width:700px;height:auto;}</style>',
                $html
            );

            return Pdf::loadHTML($domHtml)->setPaper('a4', 'landscape')->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
            ])->output();
        } catch (Throwable $e) {
            Log::channel('whatsapp-webhook')->error('Print plan PDF render failed', [
                'error' => $e->getMessage(),
            ]);

            return null;
        } finally {
            @unlink($htmlFile);
            @unlink($pdfFile);
        }
    }

    private function browserPdf(string $htmlFile, string $pdfFile): ?string
    {
        $browser = $this->browserBinary();
        if ($browser === null) {
            return null;
        }

        $profile = dirname($pdfFile) . DIRECTORY_SEPARATOR . 'chrome-' . bin2hex(random_bytes(4));
        mkdir($profile, 0755, true);
        $url = 'file:///' . str_replace('\\', '/', $htmlFile);
        $attempts = [
            ['--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check', '--disable-extensions', '--no-pdf-header-footer', '--virtual-time-budget=20000'],
            ['--headless', '--disable-gpu', '--no-first-run', '--no-pdf-header-footer'],
        ];

        try {
            foreach ($attempts as $flags) {
                @unlink($pdfFile);
                $process = new Process(array_merge(
                    [$browser],
                    $flags,
                    ['--user-data-dir=' . $profile, '--print-to-pdf=' . $pdfFile, $url]
                ));
                $process->setTimeout(60);
                $process->run();
                if (is_file($pdfFile) && filesize($pdfFile) > 1500) {
                    $binary = file_get_contents($pdfFile);

                    return $binary === false ? null : $binary;
                }
            }
        } catch (Throwable $e) {
            Log::channel('whatsapp-webhook')->warning('Browser print plan failed', [
                'error' => $e->getMessage(),
            ]);
        } finally {
            $this->deleteTree($profile);
        }

        return null;
    }

    private function browserBinary(): ?string
    {
        $candidates = [
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            '/usr/bin/google-chrome',
            '/usr/bin/chromium-browser',
            '/usr/bin/chromium',
            '/usr/bin/microsoft-edge',
        ];
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function embedImages(string $html): string
    {
        $replaced = preg_replace_callback(
            '/(<img\b[^>]*\bsrc=["\'])([^"\']+)(["\'])/i',
            function (array $match) {
                $src = html_entity_decode($match[2], ENT_QUOTES);
                $bytes = $this->imageBytes($src);
                if ($bytes === null) {
                    return $match[0];
                }

                return $match[1] . 'data:' . $this->imageMime($bytes, $src) . ';base64,' . base64_encode($bytes) . $match[3];
            },
            $html
        );

        return is_string($replaced) ? $replaced : $html;
    }

    private function imageBytes(string $src): ?string
    {
        $urls = [];
        if (stripos($src, 'image-proxy') !== false) {
            $query = parse_url($src, PHP_URL_QUERY);
            parse_str((string) $query, $params);
            if (! empty($params['url']) && preg_match('#^https?://#i', (string) $params['url'])) {
                $urls[] = (string) $params['url'];
            }
        }
        if (preg_match('#^https?://#i', $src)) {
            $urls[] = $src;
        }

        foreach ($urls as $url) {
            try {
                $response = Http::timeout(15)->withOptions(['verify' => false])->get($url);
                if (! $response->successful()) {
                    continue;
                }
                $body = $response->body();
                if ($body === '' || strlen($body) > 6000000) {
                    continue;
                }
                $head = ltrim(substr($body, 0, 40));
                if (stripos($head, '<!DOCTYPE') === 0 || stripos($head, '<html') === 0) {
                    continue;
                }

                return $body;
            } catch (Throwable $e) {
                continue;
            }
        }

        return null;
    }

    private function imageMime(string $bytes, string $url): string
    {
        if (str_starts_with($bytes, "\x89PNG")) {
            return 'image/png';
        }
        if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if (str_starts_with($bytes, 'GIF8')) {
            return 'image/gif';
        }
        $trim = ltrim($bytes);
        if (str_starts_with($trim, '<svg') || str_contains(strtolower($url), '.svg')) {
            return 'image/svg+xml';
        }

        return 'image/png';
    }

    private function deleteTree(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->deleteTree($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
