<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Browse + CSV export for Estimation AI training datasets.
 * Source of truth for quote rows: quote_versions (+ latests / details / lookups).
 */
class EstimationAiDatasetController extends Controller
{
    private const INCH_TO_MM = 25.4;

    /** Plastic mold product image id — excluded from Estimation AI datasets / report. */
    private const PLASTIC_MOLD_IMAGE_ID = 166;

    /** Only packaging types 1–3 are Estimation AI eligible (type < 4). */
    private const MAX_ELIGIBLE_TYPE_EXCLUSIVE = 4;

    /** Inclusive export window for quote activity. */
    private const DATE_FROM = '2025-01-01 00:00:00';
    private const DATE_TO = '2026-11-30 23:59:59';

    public function index()
    {
        $counts = [
            'date_from' => '2025-01-01',
            'date_to' => '2026-11-30',
            'quote_versions' => (int) $this->applyEstimationAiEligibility(
                DB::table('quote_versions as qv')
                    ->where('qv.created_at', '<=', self::DATE_TO)
                    ->whereExists(function ($q) {
                        $q->select(DB::raw(1))
                            ->from('quote_versions as qv2')
                            ->whereColumn('qv2.query_detail_id', 'qv.query_detail_id')
                            ->whereBetween('qv2.created_at', [self::DATE_FROM, self::DATE_TO]);
                        $this->applyEstimationAiEligibility($q, 'qv2');
                    }),
                'qv'
            )->count(),
            'quote_codes' => (int) $this->applyEstimationAiEligibility(
                DB::table('quote_versions as qv')
                    ->leftJoin('us_customer_order_latest_details as d', 'd.id', '=', 'qv.query_detail_id')
                    ->leftJoin('us_customer_order_latests as q', 'q.id', '=', 'qv.us_customer_order_id')
                    ->where('qv.created_at', '<=', self::DATE_TO)
                    ->whereNotNull('q.ref_order_id')
                    ->whereNotNull('d.order_no')
                    ->whereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('quote_versions as qv2')
                            ->whereColumn('qv2.query_detail_id', 'qv.query_detail_id')
                            ->whereBetween('qv2.created_at', [self::DATE_FROM, self::DATE_TO]);
                        $this->applyEstimationAiEligibility($sub, 'qv2');
                    }),
                'qv'
            )
                ->selectRaw("COUNT(DISTINCT CONCAT(q.ref_order_id, '-', d.order_no)) as c")
                ->value('c'),
            'customers' => (int) DB::table('customers')->whereNull('deleted_at')->count(),
            'sales_reps' => (int) $this->salesRepsQuery()->count(),
        ];

        return view('vendor.voyager.estimation-ai-dataset.browse', compact('counts'));
    }

    /**
     * Estimation AI eligible rows: type < 4 and not plastic mold (image != 166).
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     * @return \Illuminate\Database\Query\Builder
     */
    private function applyEstimationAiEligibility($query, string $alias = '')
    {
        $prefix = $alias !== '' ? ($alias . '.') : '';

        return $query
            ->where($prefix . 'type', '<', self::MAX_ELIGIBLE_TYPE_EXCLUSIVE)
            ->where(function ($q) use ($prefix) {
                $q->whereNull($prefix . 'image')
                    ->orWhere($prefix . 'image', '!=', self::PLASTIC_MOLD_IMAGE_ID);
            });
    }

    public function exportReport(Request $request): StreamedResponse
    {
        @set_time_limit(0);

        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'format' => 'nullable|in:xlsx,csv',
        ]);

        $dateFrom = Carbon::parse($request->input('date_from'))->startOfDay()->toDateTimeString();
        $dateTo = Carbon::parse($request->input('date_to'))->endOfDay()->toDateTimeString();
        $format = $request->input('format', 'xlsx') === 'csv' ? 'csv' : 'xlsx';

        $rows = $this->buildComparisonReportRows($dateFrom, $dateTo);
        $stamp = Carbon::parse($dateFrom)->format('Ymd') . '_' . Carbon::parse($dateTo)->format('Ymd');

        return $this->streamEstimationAiComparisonDownload(
            $rows,
            'Estimation AI Quote Report',
            'Quote versions between '
                . Carbon::parse($dateFrom)->toDateString()
                . ' and '
                . Carbon::parse($dateTo)->toDateString(),
            'estimation_ai_report_' . $stamp,
            $format
        );
    }

    /**
     * Same report as exportReport, but the date window filters
     * us_customer_order_latests.quote_date (quoted_at) and includes those
     * us_customer_order_latest_details — not quote_versions.created_at.
     */
    public function exportQuotedOrdersReport(Request $request): StreamedResponse
    {
        @set_time_limit(0);

        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'format' => 'nullable|in:xlsx,csv',
            'limit' => 'nullable|integer|min:1',
        ]);

        $dateFrom = Carbon::parse($request->input('date_from'))->startOfDay()->toDateTimeString();
        $dateTo = Carbon::parse($request->input('date_to'))->endOfDay()->toDateTimeString();
        $format = $request->input('format', 'xlsx') === 'csv' ? 'csv' : 'xlsx';
        $limitInput = $request->input('limit');
        $limit = ($limitInput === null || $limitInput === '')
            ? null
            : max(1, (int) $limitInput);

        $rows = $this->buildQuotedOrdersComparisonReportRows($dateFrom, $dateTo, $limit);
        $stamp = Carbon::parse($dateFrom)->format('Ymd') . '_' . Carbon::parse($dateTo)->format('Ymd');

        $subtitle = 'Orders with quote_date between '
            . Carbon::parse($dateFrom)->toDateString()
            . ' and '
            . Carbon::parse($dateTo)->toDateString();
        if ($limit !== null) {
            $subtitle .= ' (first ' . $limit . ' records)';
        }

        return $this->streamEstimationAiComparisonDownload(
            $rows,
            'Estimation AI Quoted Orders Report',
            $subtitle,
            'estimation_ai_quoted_orders_report_' . $stamp,
            $format
        );
    }

    public function exportCustomers(): StreamedResponse
    {
        $headers = [
            'customer_id',
            'customer_name',
            'customer_segment',
            'primary_sales_rep_id',
            'personality',
            'preferred_margin_pct',
            'price_sensitivity',
            'avg_negotiation_rounds',
        ];

        return $this->streamCsv('customers.csv', $headers, function ($out) {
            DB::table('customers')
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->select(['id', 'name', 'company_name', 'sale_representative'])
                ->chunkById(1000, function ($rows) use ($out) {
                    foreach ($rows as $row) {
                        $name = trim((string) ($row->company_name ?: $row->name ?: ''));
                        fputcsv($out, [
                            (string) $row->id,
                            $name,
                            '', // customer_segment
                            $row->sale_representative ? (string) $row->sale_representative : '',
                            '', // personality
                            '', // preferred_margin_pct
                            '', // price_sensitivity
                            '', // avg_negotiation_rounds
                        ]);
                    }
                });
        });
    }

    public function exportSalesReps(): StreamedResponse
    {
        $headers = [
            'sales_rep_id',
            'sales_rep_name',
            'region',
            'tenure_years',
            'close_style',
        ];

        return $this->streamCsv('sales_reps.csv', $headers, function ($out) {
            foreach ($this->salesRepsQuery()->orderBy('id')->get(['id', 'name', 'created_at']) as $row) {
                fputcsv($out, [
                    (string) $row->id,
                    (string) ($row->name ?? ''),
                    '', // region
                    $this->tenureYears($row->created_at),
                    '', // close_style
                ]);
            }
        });
    }

    public function exportQuoteVersions(): StreamedResponse
    {
        $headers = [
            'quote_code',
            'version_no',
            'version_created_at',
            'product_category',
            'product_type',
            'quantity',
            'length_mm',
            'width_mm',
            'height_mm',
            'material',
            'gsm',
            'colors',
            'finishing',
            'unit_cost',
            'estimated_unit_price',
            'margin_pct',
            'sales_rep_id',
            'customer_id',
            'customer_segment',
            'estimation_user_id',
            'negotiation_round',
            'discount_requested_pct',
            'is_final_version',
            'is_approved',
            'customer_accepted',
            'order_value',
            'approved_at',
            'notes',
        ];

        return $this->streamCsv('quote_versions.csv', $headers, function ($out) {
            $finishNames = DB::table('finishing_options')->pluck('name', 'id');
            $versionMeta = $this->buildQuoteVersionMeta();

            $this->chunkQuoteVersionRows(function ($rows) use ($out, $finishNames, $versionMeta) {
                foreach ($rows as $row) {
                    $quoteCode = $this->quoteCode($row->ref_order_id, $row->order_no);
                    if ($quoteCode === null) {
                        continue;
                    }

                    $meta = $versionMeta[$row->id] ?? null;
                    if (!$meta) {
                        continue;
                    }

                    $tier = $this->selectedTierFirst($row->selected_tier);
                    $qty = $this->tierQty($row, $tier);
                    $unitCost = $this->tierFloat($row, 'actual_cost', $tier);
                    $estimatedUnitPrice = $this->tierFloat($row, 'unit_cost', $tier);

                    // Training requires positive qty, sale price, and unit_cost (actual cost).
                    if (
                        $qty <= 0
                        || !$this->isPositiveUnitPrice($estimatedUnitPrice)
                        || !$this->isPositiveUnitPrice($unitCost)
                    ) {
                        continue;
                    }

                    $marginPct = round((($estimatedUnitPrice - $unitCost) / $estimatedUnitPrice) * 100, 4);

                    $openingPrice = $meta['opening_unit_price'];
                    $discountPct = 0.0;
                    if ($openingPrice > 0) {
                        $discountPct = round((($openingPrice - $estimatedUnitPrice) / $openingPrice) * 100, 4);
                    }

                    $dims = $this->dimensionsMm($row);
                    // Sample rule: final/approved only when customer accepted this version
                    // (NOT chronological last). Lost quotes keep all flags at 0.
                    $isApproved = (int) ($row->approved ?? 0) === 1 ? 1 : 0;
                    $isFinal = $isApproved;
                    $orderValue = $isApproved
                        ? round($estimatedUnitPrice * $qty, 4)
                        : '';

                    fputcsv($out, [
                        $quoteCode,
                        $meta['version_no'],
                        $row->created_at ? (string) $row->created_at : '',
                        (string) ($row->product_category ?? ''),
                        (string) ($row->product_type ?? ''),
                        $qty,
                        $dims['length_mm'],
                        $dims['width_mm'],
                        $dims['height_mm'],
                        (string) ($row->material_name ?? ''),
                        '', // gsm not available
                        (string) ($row->color ?? ''),
                        $this->finishingLabel($row, $finishNames),
                        $unitCost,
                        $estimatedUnitPrice,
                        $marginPct !== null ? $marginPct : '',
                        $row->sale_rep_id ? (string) $row->sale_rep_id : '',
                        $row->customer_id ? (string) $row->customer_id : '',
                        '', // customer_segment
                        $row->quote_by ? (string) $row->quote_by : '',
                        $meta['version_no'],
                        $discountPct,
                        $isFinal,
                        $isApproved,
                        $isApproved,
                        $orderValue,
                        ($isApproved && $row->updated_at) ? (string) $row->updated_at : '',
                        (string) ($row->job_name ?? ''),
                    ]);
                }
            });
        });
    }

    public function exportQuoteOutcomes(): StreamedResponse
    {
        $headers = [
            'quote_code',
            'customer_id',
            'sales_rep_id',
            'product_category',
            'n_versions',
            'opening_unit_price',
            'final_unit_price',
            'last_unit_price',
            'unit_cost',
            'final_margin_pct',
            'customer_accepted',
            'is_approved',
            'order_value',
            'approved_at',
            'first_version_at',
            'last_version_at',
            'approved_version_no',
        ];

        return $this->streamCsv('quote_outcomes.csv', $headers, function ($out) {
            $versionMeta = $this->buildQuoteVersionMeta();
            $byCode = [];

            $this->chunkQuoteVersionRows(function ($rows) use (&$byCode, $versionMeta) {
                foreach ($rows as $row) {
                    $quoteCode = $this->quoteCode($row->ref_order_id, $row->order_no);
                    if ($quoteCode === null) {
                        continue;
                    }
                    $meta = $versionMeta[$row->id] ?? null;
                    if (!$meta) {
                        continue;
                    }

                    $tier = $this->selectedTierFirst($row->selected_tier);
                    $qty = $this->tierQty($row, $tier);
                    $unitCost = $this->tierFloat($row, 'actual_cost', $tier);
                    $estimatedUnitPrice = $this->tierFloat($row, 'unit_cost', $tier);
                    // Training requires positive qty, sale price, and unit_cost (actual cost).
                    if (
                        $qty <= 0
                        || !$this->isPositiveUnitPrice($estimatedUnitPrice)
                        || !$this->isPositiveUnitPrice($unitCost)
                    ) {
                        continue;
                    }

                    $versionNo = (int) $meta['version_no'];
                    $approved = (int) ($row->approved ?? 0) === 1 ? 1 : 0;

                    if (!isset($byCode[$quoteCode])) {
                        $byCode[$quoteCode] = [
                            'quote_code' => $quoteCode,
                            'customer_id' => $row->customer_id ? (string) $row->customer_id : '',
                            'sales_rep_id' => $row->sale_rep_id ? (string) $row->sale_rep_id : '',
                            'product_category' => (string) ($row->product_category ?? ''),
                            'n_versions' => 0,
                            'opening_unit_price' => $estimatedUnitPrice,
                            'final_unit_price' => '',
                            'last_unit_price' => $estimatedUnitPrice,
                            'unit_cost' => $unitCost,
                            'customer_accepted' => 0,
                            'is_approved' => 0,
                            'order_value' => '',
                            'approved_at' => '',
                            'first_version_at' => (string) ($row->created_at ?? ''),
                            'last_version_at' => (string) ($row->created_at ?? ''),
                            'approved_version_no' => '',
                            '_last_version_no' => 0,
                            '_approved_version_no' => 0,
                        ];
                    }

                    $agg = &$byCode[$quoteCode];
                    $agg['n_versions'] = max($agg['n_versions'], $versionNo);

                    if ($versionNo === 1) {
                        $agg['opening_unit_price'] = $estimatedUnitPrice;
                        $agg['first_version_at'] = (string) ($row->created_at ?? '');
                    }

                    // Chronological latest (may be unaccepted / lost).
                    if ($versionNo >= (int) $agg['_last_version_no']) {
                        $agg['_last_version_no'] = $versionNo;
                        $agg['last_unit_price'] = $estimatedUnitPrice;
                        $agg['last_version_at'] = (string) ($row->created_at ?? '');
                        // Keep latest unit_cost as fallback when quote is lost.
                        if (!$agg['is_approved']) {
                            $agg['unit_cost'] = $unitCost;
                        }
                    }

                    // Accepted closing version only (sample: blank finals when lost).
                    if ($approved && $versionNo >= (int) $agg['_approved_version_no']) {
                        $agg['_approved_version_no'] = $versionNo;
                        $agg['final_unit_price'] = $estimatedUnitPrice;
                        $agg['unit_cost'] = $unitCost;
                        $agg['customer_accepted'] = 1;
                        $agg['is_approved'] = 1;
                        $agg['order_value'] = round($estimatedUnitPrice * $qty, 4);
                        $agg['approved_at'] = (string) ($row->updated_at ?? $row->created_at ?? '');
                        $agg['approved_version_no'] = $versionNo;
                    }
                    unset($agg);
                }
            });

            foreach ($byCode as $agg) {
                // Outcomes also need a positive unit_cost for training validation.
                if (!$this->isPositiveUnitPrice(
                    is_numeric($agg['unit_cost'] ?? null) ? (float) $agg['unit_cost'] : null
                )) {
                    continue;
                }

                $finalMargin = '';
                if ($agg['final_unit_price'] !== '' && (float) $agg['final_unit_price'] > 0) {
                    $finalMargin = round(
                        (((float) $agg['final_unit_price'] - (float) $agg['unit_cost']) / (float) $agg['final_unit_price']) * 100,
                        4
                    );
                }

                fputcsv($out, [
                    $agg['quote_code'],
                    $agg['customer_id'],
                    $agg['sales_rep_id'],
                    $agg['product_category'],
                    $agg['n_versions'],
                    $agg['opening_unit_price'],
                    $agg['final_unit_price'],
                    $agg['last_unit_price'],
                    $agg['unit_cost'],
                    $finalMargin,
                    $agg['customer_accepted'],
                    $agg['is_approved'],
                    $agg['order_value'],
                    $agg['approved_at'],
                    $agg['first_version_at'],
                    $agg['last_version_at'],
                    $agg['approved_version_no'],
                ]);
            }
        });
    }

    public function exportAll()
    {
        if (!class_exists(ZipArchive::class)) {
            return redirect()->back()->with([
                'message' => 'ZipArchive PHP extension is required for Export All.',
                'alert-type' => 'error',
            ]);
        }

        @set_time_limit(0);
        $tmpDir = storage_path('app/estimation_ai_exports');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $stamp = date('Ymd_His');
        $zipPath = $tmpDir . '/estimation_ai_dataset_' . $stamp . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return redirect()->back()->with([
                'message' => 'Unable to create zip file.',
                'alert-type' => 'error',
            ]);
        }

        $writers = [
            'customers.csv' => function ($path) {
                $this->writeCsvFile($path, [
                    'customer_id',
                    'customer_name',
                    'customer_segment',
                    'primary_sales_rep_id',
                    'personality',
                    'preferred_margin_pct',
                    'price_sensitivity',
                    'avg_negotiation_rounds',
                ], function ($out) {
                    DB::table('customers')->whereNull('deleted_at')->orderBy('id')
                        ->select(['id', 'name', 'company_name', 'sale_representative'])
                        ->chunkById(1000, function ($rows) use ($out) {
                            foreach ($rows as $row) {
                                fputcsv($out, [
                                    (string) $row->id,
                                    trim((string) ($row->company_name ?: $row->name ?: '')),
                                    '',
                                    $row->sale_representative ? (string) $row->sale_representative : '',
                                    '',
                                    '',
                                    '',
                                    '',
                                ]);
                            }
                        });
                });
            },
            'sales_reps.csv' => function ($path) {
                $this->writeCsvFile($path, [
                    'sales_rep_id',
                    'sales_rep_name',
                    'region',
                    'tenure_years',
                    'close_style',
                ], function ($out) {
                    foreach ($this->salesRepsQuery()->orderBy('id')->get(['id', 'name', 'created_at']) as $row) {
                        fputcsv($out, [
                            (string) $row->id,
                            (string) ($row->name ?? ''),
                            '',
                            $this->tenureYears($row->created_at),
                            '',
                        ]);
                    }
                });
            },
            'quote_versions.csv' => function ($path) {
                $response = $this->exportQuoteVersions();
                $this->captureStreamedCsv($response, $path);
            },
            'quote_outcomes.csv' => function ($path) {
                $response = $this->exportQuoteOutcomes();
                $this->captureStreamedCsv($response, $path);
            },
        ];

        $created = [];
        foreach ($writers as $name => $writer) {
            $path = $tmpDir . '/' . $stamp . '_' . $name;
            $writer($path);
            $zip->addFile($path, $name);
            $created[] = $path;
        }

        $zip->close();
        foreach ($created as $path) {
            @unlink($path);
        }

        return response()->download($zipPath)->deleteFileAfterSend(true);
    }

    private function salesRepsQuery()
    {
        return User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->whereHas('roles', function ($q) {
            $q->where('name', 'active_agents')->whereNotIn('name', ['trainer']);
        });
    }

    private function tenureYears($createdAt): string
    {
        if (!$createdAt) {
            return '';
        }

        return (string) round(Carbon::parse($createdAt)->floatDiffInYears(Carbon::now()), 2);
    }

    /**
     * Detail lines that had at least one quote_version inside the export window.
     * Pre-window versions for these details are also exported (so history can start at v1).
     *
     * @return array<int>
     */
    private function activeDetailIdsInRange(): array
    {
        return $this->applyEstimationAiEligibility(
            DB::table('quote_versions')
                ->whereBetween('created_at', [self::DATE_FROM, self::DATE_TO])
                ->whereNotNull('query_detail_id')
        )
            ->distinct()
            ->pluck('query_detail_id')
            ->map(fn($id) => (int) $id)
            ->filter()
            ->values()
            ->all();
    }

    private function chunkQuoteVersionRows(callable $callback): void
    {
        $detailIds = $this->activeDetailIdsInRange();
        if ($detailIds === []) {
            return;
        }

        // Process detail IDs in batches so pre-window backfill stays scoped to active quotes.
        foreach (array_chunk($detailIds, 200) as $detailChunk) {
            $lastId = 0;
            while (true) {
                $ids = $this->applyEstimationAiEligibility(
                    DB::table('quote_versions')
                        ->whereIn('query_detail_id', $detailChunk)
                        ->where('created_at', '<=', self::DATE_TO)
                        ->where('id', '>', $lastId)
                )
                    ->orderBy('id')
                    ->limit(500)
                    ->pluck('id');

                if ($ids->isEmpty()) {
                    break;
                }

                $rows = $this->applyEstimationAiEligibility(
                    DB::table('quote_versions as qv')
                        ->leftJoin('us_customer_order_latest_details as d', 'd.id', '=', 'qv.query_detail_id')
                        ->leftJoin('us_customer_order_latests as q', 'q.id', '=', 'qv.us_customer_order_id')
                        ->leftJoin('file_types as ft', 'ft.type', '=', 'qv.type')
                        ->leftJoin('us_customer_order_img as img', 'img.id', '=', 'qv.image')
                        ->leftJoin('us_order_materials as mat', 'mat.id', '=', 'qv.board_id')
                        ->whereIn('qv.id', $ids->all()),
                    'qv'
                )
                    ->orderBy('qv.id')
                    ->select([
                        'qv.id',
                        'qv.query_detail_id',
                        'qv.us_customer_order_id',
                        'qv.customer_id',
                        'qv.sale_rep_id',
                        'qv.quote_by',
                        'qv.created_at',
                        'qv.updated_at',
                        'qv.dimension',
                        'qv.lenght',
                        'qv.width',
                        'qv.height',
                        'qv.color',
                        'qv.previous_finishes',
                        'qv.glass',
                        'qv.cut',
                        'qv.selected_tier',
                        'qv.sku_qty1',
                        'qv.sku_qty2',
                        'qv.sku_qty3',
                        'qv.unit_cost1',
                        'qv.unit_cost2',
                        'qv.unit_cost3',
                        'qv.actual_cost1',
                        'qv.actual_cost2',
                        'qv.actual_cost3',
                        'qv.approved',
                        'qv.job_name',
                        'q.ref_order_id',
                        'd.order_no',
                        'ft.name as product_category',
                        'img.img_name as product_type',
                        'img.dimension_name as product_dimension_name',
                        'mat.product_name as material_name',
                    ])
                    ->get();

                $callback($rows);
                $lastId = (int) $ids->last();
            }
        }
    }

    private function writeCsvFile(string $path, array $headers, callable $writer): void
    {
        $out = fopen($path, 'w');
        fputcsv($out, $headers);
        $writer($out);
        fclose($out);
    }

    private function captureStreamedCsv(StreamedResponse $response, string $path): void
    {
        $out = fopen($path, 'w');
        ob_start();
        $response->sendContent();
        fwrite($out, ob_get_clean());
        fclose($out);
    }

    /**
     * Chronological version_no + opening price per quote_version id.
     * Acceptance/final flags come from quote_versions.approved (not last version).
     *
     * @return array<int, array{version_no:int,is_last:bool,opening_unit_price:float}>
     */
    private function buildQuoteVersionMeta(): array
    {
        $detailIds = $this->activeDetailIdsInRange();
        if ($detailIds === []) {
            return [];
        }

        $meta = [];
        foreach (array_chunk($detailIds, 500) as $detailChunk) {
            $rows = $this->applyEstimationAiEligibility(
                DB::table('quote_versions as qv')
                    ->leftJoin('us_customer_order_latest_details as d', 'd.id', '=', 'qv.query_detail_id')
                    ->leftJoin('us_customer_order_latests as q', 'q.id', '=', 'qv.us_customer_order_id')
                    ->whereIn('qv.query_detail_id', $detailChunk)
                    ->where('qv.created_at', '<=', self::DATE_TO)
                    ->whereNotNull('q.ref_order_id')
                    ->whereNotNull('d.order_no'),
                'qv'
            )
                ->orderBy('q.ref_order_id')
                ->orderBy('d.order_no')
                ->orderBy('qv.created_at')
                ->orderBy('qv.id')
                ->select([
                    'qv.id',
                    'qv.created_at',
                    'qv.selected_tier',
                    'qv.unit_cost1',
                    'qv.unit_cost2',
                    'qv.unit_cost3',
                    'qv.actual_cost1',
                    'qv.actual_cost2',
                    'qv.actual_cost3',
                    'qv.sku_qty1',
                    'qv.sku_qty2',
                    'qv.sku_qty3',
                    'q.ref_order_id',
                    'd.order_no',
                ])
                ->get();

            $grouped = [];
            foreach ($rows as $row) {
                $code = $this->quoteCode($row->ref_order_id, $row->order_no);
                if ($code === null) {
                    continue;
                }
                $grouped[$code][] = $row;
            }

            foreach ($grouped as $versions) {
                // Drop versions with missing/0 sale price, unit_cost, or qty — invalid for training.
                $priced = [];
                foreach ($versions as $row) {
                    $tier = $this->selectedTierFirst($row->selected_tier);
                    $price = $this->tierFloat($row, 'unit_cost', $tier);
                    $cost = $this->tierFloat($row, 'actual_cost', $tier);
                    $qty = $this->tierQty($row, $tier);
                    if (
                        $qty <= 0
                        || !$this->isPositiveUnitPrice($price)
                        || !$this->isPositiveUnitPrice($cost)
                    ) {
                        continue;
                    }
                    $priced[] = ['row' => $row, 'price' => $price];
                }

                $count = count($priced);
                if ($count === 0) {
                    continue;
                }

                $opening = (float) $priced[0]['price'];
                foreach ($priced as $index => $item) {
                    $meta[(int) $item['row']->id] = [
                        'version_no' => $index + 1,
                        'is_last' => ($index + 1) === $count,
                        'opening_unit_price' => $opening,
                    ];
                }
            }
        }

        return $meta;
    }

    private function quoteCode($refOrderId, $orderNo): ?string
    {
        if ($refOrderId === null || $orderNo === null || $orderNo === '') {
            return null;
        }

        return (string) $refOrderId . '-' . (string) $orderNo;
    }

    /**
     * Report rows for details whose parent order quote_date (quoted_at) is in range.
     * Uses the latest quote_version per detail, then reuses the shared AI compare pipeline.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildQuotedOrdersComparisonReportRows(string $dateFrom, string $dateTo, ?int $limit = null): array
    {
        $detailQuery = $this->applyEstimationAiEligibility(
            DB::table('us_customer_order_latest_details as d')
                ->join('us_customer_order_latests as q', 'q.id', '=', 'd.us_customer_order_id')
                ->whereNotNull('q.quote_date')
                ->whereBetween('q.quote_date', [$dateFrom, $dateTo])
                ->orderBy('q.quote_date')
                ->orderBy('d.id')
                ->select('d.id'),
            'd'
        );

        if ($limit !== null && $limit > 0) {
            $detailQuery->limit($limit);
        }

        $detailIds = $detailQuery
            ->pluck('d.id')
            ->map(fn($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($detailIds === []) {
            return [];
        }

        $latestIds = [];
        foreach (array_chunk($detailIds, 500) as $detailChunk) {
            $chunkIds = $this->applyEstimationAiEligibility(
                DB::table('quote_versions')
                    ->select(DB::raw('MAX(id) as id'))
                    ->whereIn('query_detail_id', $detailChunk)
            )
                ->groupBy('query_detail_id')
                ->pluck('id')
                ->all();
            foreach ($chunkIds as $id) {
                $latestIds[] = (int) $id;
            }
        }

        return $this->buildComparisonReportRowsFromVersionIds($latestIds);
    }

    /**
     * Shared Estimation AI compare pipeline for a list of quote_versions.id values.
     * Used by the quoted-orders export; existing buildComparisonReportRows is unchanged.
     *
     * @param  array<int, int>  $latestIds
     * @return array<int, array<string, mixed>>
     */
    private function buildComparisonReportRowsFromVersionIds(array $latestIds): array
    {
        $latestIds = array_values(array_filter(array_map('intval', $latestIds)));
        if ($latestIds === []) {
            return [];
        }

        $finishNames = DB::table('finishing_options')->pluck('name', 'id');
        $pending = [];
        $batchPayload = [];

        foreach (array_chunk($latestIds, 100) as $idChunk) {
            $versions = $this->applyEstimationAiEligibility(
                DB::table('quote_versions as qv')
                    ->leftJoin('us_customer_order_latest_details as d', 'd.id', '=', 'qv.query_detail_id')
                    ->leftJoin('us_customer_order_latests as q', 'q.id', '=', 'qv.us_customer_order_id')
                    ->leftJoin('file_types as ft', 'ft.type', '=', 'qv.type')
                    ->leftJoin('us_customer_order_img as img', 'img.id', '=', 'qv.image')
                    ->leftJoin('us_order_materials as mat', 'mat.id', '=', 'qv.board_id')
                    ->whereIn('qv.id', $idChunk),
                'qv'
            )
                ->orderBy('qv.id')
                ->select([
                    'qv.id',
                    'qv.query_detail_id',
                    'qv.customer_id',
                    'qv.sale_rep_id',
                    'qv.dimension',
                    'qv.lenght',
                    'qv.width',
                    'qv.height',
                    'qv.color',
                    'qv.previous_finishes',
                    'qv.glass',
                    'qv.cut',
                    'qv.selected_tier',
                    'qv.sku_qty1',
                    'qv.sku_qty2',
                    'qv.sku_qty3',
                    'qv.unit_cost1',
                    'qv.unit_cost2',
                    'qv.unit_cost3',
                    'qv.actual_cost1',
                    'qv.actual_cost2',
                    'qv.actual_cost3',
                    'qv.job_name',
                    'q.ref_order_id',
                    'q.tags as order_tags',
                    'd.order_no',
                    'ft.name as category',
                    'img.img_name as product',
                    'img.dimension_name as product_dimension_name',
                    'mat.product_name as material',
                ])
                ->get();

            foreach ($versions as $version) {
                $version->product_dimension_name = $version->product_dimension_name ?? null;

                $tier = $this->selectedTierFirst($version->selected_tier);
                $salePrice = $this->tierFloat($version, 'unit_cost', $tier);
                $quantities = [
                    $this->tierQty($version, 1),
                    $this->tierQty($version, 2),
                    $this->tierQty($version, 3),
                ];
                $unitCosts = [
                    $this->tierFloat($version, 'actual_cost', 1) ?? 0.0,
                    $this->tierFloat($version, 'actual_cost', 2) ?? 0.0,
                    $this->tierFloat($version, 'actual_cost', 3) ?? 0.0,
                ];

                $quoteRef = $this->reportQuoteRef($version);
                $pending[$quoteRef] = [
                    'quote_ref' => $version->ref_order_id !== null ? (string) $version->ref_order_id : '',
                    'order_no' => $version->order_no !== null ? (string) $version->order_no : '',
                    'category' => (string) ($version->category ?? ''),
                    'product' => (string) ($version->product ?? ''),
                    'material' => (string) ($version->material ?? ''),
                    'sizes' => $this->sizesLabel($version),
                    'finishes' => $this->finishingLabel($version, $finishNames),
                    'calculated_unit_cost' => $this->tierFloat($version, 'actual_cost', $tier),
                    'sale_price' => $salePrice,
                    'notes' => (string) ($version->job_name ?? ''),
                    'selected_tier' => $tier,
                ];

                $batchPayload[] = $this->buildBatchRecommendItem(
                    $quoteRef,
                    $version,
                    $quantities,
                    $unitCosts,
                    $finishNames
                );
            }
        }

        $aiByRef = $this->fetchEstimationAiCostsBatch($batchPayload);
        $rows = [];
        foreach ($pending as $quoteRef => $row) {
            $tier = (int) $row['selected_tier'];
            $estimationCost = $this->pickRecommendedUnitPrice($aiByRef[$quoteRef] ?? null, $tier);
            unset($row['selected_tier']);
            $row['estimation_ai_cost'] = $estimationCost;
            $row['difference'] = ($row['sale_price'] !== null && $estimationCost !== null)
                ? round((float) $row['sale_price'] - $estimationCost, 4)
                : null;
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    private function comparisonReportHeaders(): array
    {
        return [
            'Quote Ref',
            'Order No',
            'Category',
            'Product',
            'Material',
            'Sizes',
            'Finishes',
            'Calculated Unit Cost',
            'Sale Price',
            'Estimation AI Cost',
            'Difference',
            'Notes',
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<int, mixed>
     */
    private function comparisonReportRowValues(array $row): array
    {
        return [
            $row['quote_ref'] ?? '',
            $row['order_no'] ?? '',
            $row['category'] ?? '',
            $row['product'] ?? '',
            $row['material'] ?? '',
            $row['sizes'] ?? '',
            $row['finishes'] ?? '',
            $row['calculated_unit_cost'] ?? null,
            $row['sale_price'] ?? null,
            $row['estimation_ai_cost'] ?? null,
            $row['difference'] ?? null,
            $row['notes'] ?? '',
        ];
    }

    /**
     * Stream comparison report as Excel or CSV.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function streamEstimationAiComparisonDownload(
        array $rows,
        string $title,
        string $subtitle,
        string $filenameBase,
        string $format = 'xlsx'
    ): StreamedResponse {
        if ($format === 'csv') {
            $headers = $this->comparisonReportHeaders();

            return $this->streamCsv($filenameBase . '.csv', $headers, function ($out) use ($rows) {
                foreach ($rows as $row) {
                    fputcsv($out, $this->comparisonReportRowValues($row));
                }
            });
        }

        return $this->streamEstimationAiComparisonExcel(
            $rows,
            $title,
            $subtitle,
            $filenameBase . '.xlsx'
        );
    }

    /**
     * Stream a comparison report spreadsheet (shared by quote-version + quoted-orders export).
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function streamEstimationAiComparisonExcel(
        array $rows,
        string $title,
        string $subtitle,
        string $filename
    ): StreamedResponse {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Estimation AI Report');

        $sheet->setCellValue('A1', $title);
        $sheet->setCellValue('A2', $subtitle);
        $sheet->mergeCells('A1:L1');
        $sheet->mergeCells('A2:L2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $headers = $this->comparisonReportHeaders();

        $headerRow = 4;
        foreach ($headers as $i => $header) {
            $sheet->setCellValueByColumnAndRow($i + 1, $headerRow, $header);
        }

        $sheet->getStyle('A' . $headerRow . ':L' . $headerRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F5C45']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $excelRow = $headerRow + 1;
        foreach ($rows as $row) {
            $values = $this->comparisonReportRowValues($row);
            foreach ($values as $i => $value) {
                $sheet->setCellValueByColumnAndRow($i + 1, $excelRow, $value);
            }

            $sheet->getStyle('A' . $excelRow . ':L' . $excelRow)->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
            $sheet->getStyle('H' . $excelRow . ':K' . $excelRow)
                ->getNumberFormat()
                ->setFormatCode('#,##0.0000');

            $excelRow++;
        }

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Latest quote_version per detail inside the date window, with Estimation AI compare.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildComparisonReportRows(string $dateFrom, string $dateTo): array
    {
        $finishNames = DB::table('finishing_options')->pluck('name', 'id');

        $latestIds = $this->applyEstimationAiEligibility(
            DB::table('quote_versions')
                ->select(DB::raw('MAX(id) as id'))
                ->whereBetween('created_at', [$dateFrom, $dateTo])
                ->whereNotNull('query_detail_id')
        )
            ->groupBy('query_detail_id')
            ->pluck('id')
            ->all();

        if ($latestIds === []) {
            return [];
        }

        $pending = [];
        $batchPayload = [];

        foreach (array_chunk($latestIds, 100) as $idChunk) {
            $versions = $this->applyEstimationAiEligibility(
                DB::table('quote_versions as qv')
                    ->leftJoin('us_customer_order_latest_details as d', 'd.id', '=', 'qv.query_detail_id')
                    ->leftJoin('us_customer_order_latests as q', 'q.id', '=', 'qv.us_customer_order_id')
                    ->leftJoin('file_types as ft', 'ft.type', '=', 'qv.type')
                    ->leftJoin('us_customer_order_img as img', 'img.id', '=', 'qv.image')
                    ->leftJoin('us_order_materials as mat', 'mat.id', '=', 'qv.board_id')
                    ->whereIn('qv.id', $idChunk),
                'qv'
            )
                ->orderBy('qv.id')
                ->select([
                    'qv.id',
                    'qv.query_detail_id',
                    'qv.customer_id',
                    'qv.sale_rep_id',
                    'qv.dimension',
                    'qv.lenght',
                    'qv.width',
                    'qv.height',
                    'qv.color',
                    'qv.previous_finishes',
                    'qv.glass',
                    'qv.cut',
                    'qv.selected_tier',
                    'qv.sku_qty1',
                    'qv.sku_qty2',
                    'qv.sku_qty3',
                    'qv.unit_cost1',
                    'qv.unit_cost2',
                    'qv.unit_cost3',
                    'qv.actual_cost1',
                    'qv.actual_cost2',
                    'qv.actual_cost3',
                    'qv.job_name',
                    'q.ref_order_id',
                    'q.tags as order_tags',
                    'd.order_no',
                    'ft.name as category',
                    'img.img_name as product',
                    'img.dimension_name as product_dimension_name',
                    'mat.product_name as material',
                ])
                // ->where('qv.us_customer_order_id',22435)
                // ->where('d.order_no',35226)
                ->get();

            foreach ($versions as $version) {
                $version->product_dimension_name = $version->product_dimension_name ?? null;

                $tier = $this->selectedTierFirst($version->selected_tier);
                $salePrice = $this->tierFloat($version, 'unit_cost', $tier);
                $quantities = [
                    $this->tierQty($version, 1),
                    $this->tierQty($version, 2),
                    $this->tierQty($version, 3),
                ];
                $unitCosts = [
                    $this->tierFloat($version, 'actual_cost', 1) ?? 0.0,
                    $this->tierFloat($version, 'actual_cost', 2) ?? 0.0,
                    $this->tierFloat($version, 'actual_cost', 3) ?? 0.0,
                ];

                $quoteRef = $this->reportQuoteRef($version);
                $pending[$quoteRef] = [
                    'quote_ref' => $version->ref_order_id !== null ? (string) $version->ref_order_id : '',
                    'order_no' => $version->order_no !== null ? (string) $version->order_no : '',
                    'category' => (string) ($version->category ?? ''),
                    'product' => (string) ($version->product ?? ''),
                    'material' => (string) ($version->material ?? ''),
                    'sizes' => $this->sizesLabel($version),
                    'finishes' => $this->finishingLabel($version, $finishNames),
                    'calculated_unit_cost' => $this->tierFloat($version, 'actual_cost', $tier),
                    'sale_price' => $salePrice,
                    'notes' => (string) ($version->job_name ?? ''),
                    'selected_tier' => $tier,
                ];

                $batchPayload[] = $this->buildBatchRecommendItem(
                    $quoteRef,
                    $version,
                    $quantities,
                    $unitCosts,
                    $finishNames
                );
            }
        }

        $aiByRef = $this->fetchEstimationAiCostsBatch($batchPayload);

        $rows = [];
        foreach ($pending as $quoteRef => $row) {
            $tier = (int) $row['selected_tier'];
            $estimationCost = $this->pickRecommendedUnitPrice($aiByRef[$quoteRef] ?? null, $tier);
            unset($row['selected_tier']);
            $row['estimation_ai_cost'] = $estimationCost;
            $row['difference'] = ($row['sale_price'] !== null && $estimationCost !== null)
                ? round((float) $row['sale_price'] - $estimationCost, 4)
                : null;
            $rows[] = $row;
        }

        return $rows;
    }

    private function reportQuoteRef(object $version): string
    {
        $ref = $version->ref_order_id;
        $orderNo = $version->order_no;
        if ($ref !== null && $ref !== '' && $orderNo !== null && $orderNo !== '') {
            return (string) $ref . '-' . (string) $orderNo;
        }

        return 'qv-' . (string) $version->id;
    }

    private function buildBatchRecommendItem(
        string $quoteRef,
        object $version,
        array $quantities,
        array $unitCosts,
        $finishNames
    ): array {
        $dims = $this->dimensionsMm($version);
        $uniqueCosts = array_values(array_unique(array_map(fn($c) => round((float) $c, 4), $unitCosts)));

        $item = [
            'quote_ref' => $quoteRef,
            'specs' => [
                'product_category' => (string) ($version->category ?? ''),
                'product_type' => (string) ($version->product ?? ''),
                'length_mm' => $dims['length_mm'] === '' ? 0.0 : (float) $dims['length_mm'],
                'width_mm' => $dims['width_mm'] === '' ? 0.0 : (float) $dims['width_mm'],
                'height_mm' => $dims['height_mm'] === '' ? 0.0 : (float) $dims['height_mm'],
                'material' => (string) ($version->material ?? ''),
                'gsm' => null,
                'colors' => (string) ($version->color ?? ''),
                'finishing' => $this->finishingLabel($version, $finishNames),
            ],
            'quantities' => $quantities,
            'customer_id' => (string) ($version->customer_id ?? ''),
            'sales_rep_id' => (string) ($version->sale_rep_id ?? ''),
            'is_reprint' => ((int) ($version->order_tags ?? 0) === 1) ? 1 : 0,
        ];

        if (count($uniqueCosts) === 1) {
            $item['unit_cost'] = $uniqueCosts[0];
        } else {
            $item['unit_costs'] = $unitCosts;
        }

        return $item;
    }

    /**
     * Batch POST /estimation-ai/recommend with data: [...].
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, array<string, mixed>> keyed by quote_ref
     */
    private function fetchEstimationAiCostsBatch(array $items): array
    {
        if ($items === []) {
            return [];
        }

        $url = config('ai_pricing.estimation_recommend_url');
        $bearerToken = trim((string) config('ai_pricing.v2_bearer_token'));
        if (empty($url) || $url === '/estimation-ai/recommend' || $bearerToken === '') {
            return [];
        }
        if (stripos($bearerToken, 'Bearer ') === 0) {
            $bearerToken = trim(substr($bearerToken, 7));
        }

        $byRef = [];
        $timeout = max(60, (int) config('ai_pricing.timeout', 30) * 3);
        // estimation_5 batch response:
        // { model, selected_model, count, results: [ { quote_ref, tiers: [ { recommended_unit_price, customer_unit_price, ... } ] } ] }
        $estimationModel = (string) config('ai_pricing.estimation_model', 'estimation_5');
        foreach (array_chunk($items, 20) as $chunk) {
            try {
                $response = Http::timeout($timeout)
                    ->acceptJson()
                    ->withHeaders([
                        'X-Estimation-Key' => $bearerToken,
                    ])
                    ->withToken($bearerToken)
                    ->post($url, [
                        'model' => $estimationModel,
                        'data' => array_values($chunk),
                    ]);


                if (!$response->successful()) {
                    dd($response->json(), $chunk);
                    continue;
                }

                $body = $response->json();
                if (!is_array($body)) {
                    continue;
                }

                $results = $body['results'] ?? null;
                if (!is_array($results)) {
                    // Single-shape fallback if API echoed one object.
                    $results = isset($body['quote_ref']) || isset($body['tiers']) || isset($body['recommended_unit_price'])
                        ? [$body]
                        : [];
                }

                foreach ($results as $index => $result) {
                    if (!is_array($result)) {
                        continue;
                    }
                    $ref = (string) ($result['quote_ref'] ?? ($chunk[$index]['quote_ref'] ?? ''));
                    if ($ref === '') {
                        continue;
                    }
                    $byRef[$ref] = $result;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return $byRef;
    }

    /**
     * Prefer customer_unit_price (charge), then recommended_unit_price, then first suggestion.
     * Works with estimation_5 results[].tiers[] shape.
     */
    private function pickRecommendedUnitPrice(?array $result, int $tier): ?float
    {
        if ($result === null) {
            return null;
        }

        if (isset($result['tiers']) && is_array($result['tiers'])) {
            $tierData = $result['tiers'][$tier - 1] ?? null;
            $fromTier = $this->pickUnitPriceFromTierPayload(is_array($tierData) ? $tierData : null);
            if ($fromTier !== null) {
                return $fromTier;
            }
        }

        return $this->pickUnitPriceFromTierPayload($result);
    }

    private function pickUnitPriceFromTierPayload(?array $tierData): ?float
    {
        if ($tierData === null) {
            return null;
        }

        if (isset($tierData['customer_unit_price']) && is_numeric($tierData['customer_unit_price'])) {
            return round((float) $tierData['customer_unit_price'], 4);
        }
        if (isset($tierData['recommended_unit_price']) && is_numeric($tierData['recommended_unit_price'])) {
            return round((float) $tierData['recommended_unit_price'], 4);
        }
        if (isset($tierData['suggestions'][0]['unit_price']) && is_numeric($tierData['suggestions'][0]['unit_price'])) {
            return round((float) $tierData['suggestions'][0]['unit_price'], 4);
        }

        return null;
    }

    private function sizesLabel(object $row): string
    {
        $values = json_decode((string) ($row->dimension ?? '[]'), true);
        if (is_array($values) && $values !== []) {
            $parts = [];
            foreach ($values as $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $parts[] = is_numeric($value)
                    ? rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.')
                    : (string) $value;
            }
            if ($parts !== []) {
                return implode('X', $parts);
            }
        }

        $fallback = [];
        foreach (['lenght', 'width', 'height'] as $col) {
            $val = $row->{$col} ?? null;
            if ($val === null || $val === '' || !is_numeric($val)) {
                continue;
            }
            $fallback[] = rtrim(rtrim(number_format((float) $val, 4, '.', ''), '0'), '.');
        }

        return $fallback === [] ? '' : implode('X', $fallback);
    }

    private function selectedTierFirst($selectedTierJson): int
    {
        $tiers = json_decode((string) $selectedTierJson, true);
        if (!is_array($tiers) || $tiers === []) {
            return 1;
        }

        $tier = (int) reset($tiers);
        if ($tier < 1 || $tier > 3) {
            return 1;
        }

        return $tier;
    }

    /**
     * Training datasets require positive selected-tier sale price / unit_cost values.
     */
    private function isPositiveUnitPrice(?float $price): bool
    {
        return $price !== null && $price > 0;
    }

    private function tierQty(object $row, int $tier): float
    {
        $column = 'sku_qty' . $tier;
        $raw = $row->{$column} ?? null;
        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return 0;
        }

        return (float) array_sum($decoded);
    }

    private function tierFloat(object $row, string $prefix, int $tier): ?float
    {
        $column = $prefix . $tier;
        $value = $row->{$column} ?? null;
        if ($value === null || $value === '') {
            return null;
        }

        return round((float) $value, 4);
    }

    /**
     * @return array{length_mm:float|string,width_mm:float|string,height_mm:float|string}
     */
    private function dimensionsMm(object $row): array
    {
        $names = json_decode((string) ($row->product_dimension_name ?? '[]'), true) ?: [];
        $values = json_decode((string) ($row->dimension ?? '[]'), true) ?: [];

        $map = ['length_mm' => '', 'width_mm' => '', 'height_mm' => ''];

        // Prefer named axes from product dimension_name + detail dimension (inches → mm).
        if (is_array($names) && is_array($values) && count($values) > 0) {
            foreach ($names as $i => $name) {
                if (!isset($values[$i]) || !is_numeric($values[$i])) {
                    continue;
                }
                $key = $this->axisKey((string) $name);
                if ($key) {
                    $map[$key] = round(((float) $values[$i]) * self::INCH_TO_MM, 4);
                }
            }
        }

        // Fallback: lenght / width / height columns on quote_versions (inches → mm).
        if ($map['length_mm'] === '' && is_numeric($row->lenght ?? null)) {
            $map['length_mm'] = round(((float) $row->lenght) * self::INCH_TO_MM, 4);
        }
        if ($map['width_mm'] === '' && is_numeric($row->width ?? null)) {
            $map['width_mm'] = round(((float) $row->width) * self::INCH_TO_MM, 4);
        }
        if ($map['height_mm'] === '' && is_numeric($row->height ?? null)) {
            $map['height_mm'] = round(((float) $row->height) * self::INCH_TO_MM, 4);
        }

        // Last fallback: positional [0]=L, [1]=W, [2]=H
        if ($map['length_mm'] === '' && isset($values[0]) && is_numeric($values[0])) {
            $map['length_mm'] = round(((float) $values[0]) * self::INCH_TO_MM, 4);
        }
        if ($map['width_mm'] === '' && isset($values[1]) && is_numeric($values[1])) {
            $map['width_mm'] = round(((float) $values[1]) * self::INCH_TO_MM, 4);
        }
        if ($map['height_mm'] === '' && isset($values[2]) && is_numeric($values[2])) {
            $map['height_mm'] = round(((float) $values[2]) * self::INCH_TO_MM, 4);
        }

        return $map;
    }

    private function axisKey(string $name): ?string
    {
        $n = strtolower(trim($name));
        if (in_array($n, ['l', 'length', 'len'], true)) {
            return 'length_mm';
        }
        if (in_array($n, ['w', 'width'], true)) {
            return 'width_mm';
        }
        if (in_array($n, ['h', 'height'], true)) {
            return 'height_mm';
        }

        return null;
    }

    private function finishingLabel(object $row, $finishNames): string
    {
        $excluded = array_map(
            'intval',
            array_merge(
                function_exists('onlyPricingFinishIds') ? onlyPricingFinishIds() : [],
                function_exists('notPriceDependentFinishesForMylar') ? notPriceDependentFinishesForMylar() : []
            )
        );
        $excludedLookup = array_fill_keys($excluded, true);

        $ids = json_decode((string) ($row->previous_finishes ?? '[]'), true) ?: [];
        $parts = [];
        if (is_array($ids)) {
            foreach ($ids as $id) {
                $finishId = (int) $id;
                if (isset($excludedLookup[$finishId])) {
                    continue;
                }
                $name = $finishNames[$finishId] ?? null;
                if ($name) {
                    $parts[] = $name;
                }
            }
        }

        if ($parts === []) {
            foreach (['glass', 'cut'] as $col) {
                $val = trim((string) ($row->{$col} ?? ''));
                if ($val !== '' && strtolower($val) !== 'null') {
                    $parts[] = $val;
                }
            }
        }

        return implode(', ', array_values(array_unique($parts)));
    }

    private function streamCsv(string $filename, array $headers, callable $writer): StreamedResponse
    {
        @set_time_limit(0);

        return Response::streamDownload(function () use ($headers, $writer) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            $writer($out);
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
