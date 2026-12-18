<?php

namespace App\Http\Controllers;

use App\FinishingOption;
use App\Models\FileType;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl;
use App\Models\UsCustomerOrderLatestDetails;
use App\Services\ChinaAiMylarPricingService;
use App\Services\PricingExportDimensionNormalizer;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Database\Schema\Blueprint;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DuluxOrderPricingController extends Controller
{
    private const SOURCE_DIR = 'dulux';
    private const TABLE_PREFIX = 'dulux_';
    private const COMBINE_TABLE = 'dulux_combines';
    private const SPLIT_TABLE = 'dulux_po_splits';
    private const RUNNING_METER_TABLE = 'dulux_running_meter_updates';
    private const VERIFICATION_TABLE = 'dulux_row_verifications';
    private const RMB_TO_USD_RATE = 6.6;

    private $splitCache = null;
    private $runningMeterPosCache = null;
    private $runningMeterUpdateCache = null;

    public function index(Request $request)
    {
        $sourceFiles = $this->sourceFiles();
        $pricingFileTypes = FileType::query()
            ->select('id', 'name', 'alt_name', 'type')
            ->orderBy('id')
            ->get();
        $pricingSubcategories = UsCustomerOrderImg::query()
            ->select('id', 'img_name', 'type')
            ->orderBy('img_name')
            ->get();
        $tables = $this->importedTables();
        $selectedTable = $this->selectedTable($request, $tables);
        $searchPo = trim((string) $request->input('po', ''));
        $searchDimensions = trim((string) $request->input('dimensions', ''));
        $poType = $this->normalizeFilterChoice(
            $request->input('po_type'),
            ['all', 'numeric', 'non_numeric'],
            $request->boolean('non_numeric_po') ? 'non_numeric' : 'all'
        );
        $productType = $this->normalizeFilterChoice(
            $request->input('product_type'),
            ['all', 'running_meter', 'non_running_meter'],
            $request->boolean('running_meter_products') ? 'running_meter' : 'all'
        );
        $verificationFilter = $this->normalizeFilterChoice(
            $request->input('verification'),
            ['all', 'verified', 'unverified']
        );
        $rowType = $this->normalizeFilterChoice(
            $request->input('row_type'),
            ['all', 'split', 'combined', 'running_meter_updated']
        );
        $categoryFilter = $this->normalizeCategoryFilter(
            $request->input('subcategory', 'all'),
            $pricingSubcategories
        );
        $nonNumericPo = $poType === 'non_numeric';
        $runningMeterProducts = $productType === 'running_meter';
        $advancedFilters = $this->normalizeAdvancedFilters($request->input('filters', []));
        $deferBrowseData = !$request->ajax();

        if ($deferBrowseData) {
            // Render the page shell immediately. The browser requests the actual
            // pricing data through Ajax after the controls become visible.
            $rows = collect();
            $filterCounts = $this->filterCountsFromRows($rows);
            $categoryCounts = [];
            $summary = $this->summaryFromRows($rows);
            $combineRows = collect();
            $combineSummary = $this->combineSummaryFromRows($combineRows);
        } else {
            $rows = $this->pricingRows(
                $selectedTable,
                $tables,
                $searchPo,
                $poType,
                $advancedFilters
            );
            $this->ensureSplitTable();
            $this->ensureRunningMeterUpdateTable();
            $this->ensureVerificationTable();
            $rows = $this->expandSplitPricingRows($rows);
            $rows = $this->applyRunningMeterUpdates($rows);
            $rows = $this->applyRowVerifications($rows);
            $rows = $this->attachProductCategories($rows);
            $filterCounts = $this->filterCountsFromRows($rows);
            $categoryCounts = $this->categoryCountsFromRows($rows);
            $rows = $this->applyViewFilters(
                $rows,
                $productType,
                $verificationFilter,
                $rowType,
                $categoryFilter,
                $searchDimensions
            );
            $summary = $this->summaryFromRows($rows);
            $combineRows = $this->combineRows();
            $combineSummary = $this->combineSummaryFromRows($combineRows);
        }
        $usdRate = self::RMB_TO_USD_RATE;

        return view('vendor.voyager.dulux-order-pricing.browse', compact(
            'sourceFiles',
            'pricingFileTypes',
            'pricingSubcategories',
            'tables',
            'selectedTable',
            'searchPo',
            'searchDimensions',
            'poType',
            'productType',
            'verificationFilter',
            'rowType',
            'categoryFilter',
            'categoryCounts',
            'nonNumericPo',
            'runningMeterProducts',
            'advancedFilters',
            'filterCounts',
            'rows',
            'summary',
            'combineRows',
            'combineSummary',
            'deferBrowseData',
            'usdRate'
        ));
    }

    public function import(Request $request): RedirectResponse
    {
        $requestedFile = (string) $request->input('file', 'all');
        $sourceFiles = $this->sourceFiles();

        if ($requestedFile !== 'all') {
            $sourceFiles = $sourceFiles->filter(function ($file) use ($requestedFile) {
                return $file['name'] === $requestedFile;
            })->values();
        }

        if ($sourceFiles->isEmpty()) {
            return redirect()
                ->route('admin.dulux-order-pricing.index')
                ->with('dulux_import_error', 'No matching DULUX files found in public/dulux.');
        }

        $results = [];
        $lastTable = null;

        foreach ($sourceFiles as $file) {
            try {
                $result = $this->importSourceFile($file);
                $results[] = $result;
                $lastTable = $result['table'];
            } catch (\Throwable $e) {
                $results[] = [
                    'file' => $file['name'],
                    'table' => $file['table'],
                    'status' => 'failed',
                    'message' => $e->getMessage(),
                    'raw_rows' => 0,
                    'merged_rows' => 0,
                    'skipped_rows' => 0,
                ];
            }
        }

        $redirectTable = $requestedFile === 'all' ? 'all' : $lastTable;

        return redirect()
            ->route('admin.dulux-order-pricing.index', array_filter(['table' => $redirectTable]))
            ->with('dulux_import_results', $results);
    }

    public function updateCombines(): RedirectResponse
    {
        $tables = $this->importedTables();

        if ($tables->isEmpty()) {
            return redirect()
                ->route('admin.dulux-order-pricing.index')
                ->with('dulux_combine_error', 'No monthly DULUX tables found. Import DULUX files first.');
        }

        $this->ensureVerificationTable();
        $rows = $this->buildCombineRows($tables);
        $this->rebuildCombineTable();
        $this->insertRows(self::COMBINE_TABLE, $rows);

        return redirect()
            ->route('admin.dulux-order-pricing.index', ['table' => 'all'])
            ->with('dulux_combine_result', [
                'rows' => count($rows),
                'tables' => $tables->count(),
                'rate' => self::RMB_TO_USD_RATE,
            ]);
    }

    public function logs(string $table, int $id)
    {
        if (!$this->isDuluxTableName($table) || !Schema::hasTable($table)) {
            abort(404);
        }

        $select = ['id', 'po', 'source_file'];

        if (Schema::hasColumn($table, 'raw_rows')) {
            $select[] = 'raw_rows';
        } else {
            $select[] = DB::raw("'[]' as raw_rows");
        }

        $row = DB::table($table)->select($select)->where('id', $id)->first();

        if (!$row) {
            abort(404);
        }

        $logs = json_decode($row->raw_rows ?? '[]', true);
        $pos = $this->combinedPoParts((string) ($row->po ?? ''));

        if ($pos === [] && $this->normalizePo($row->po) !== '') {
            $pos = [$this->normalizePo($row->po)];
        }

        return response()->json([
            'po' => $row->po,
            'source_file' => $row->source_file,
            'logs' => is_array($logs) ? $logs : [],
            'order_stats' => $this->orderStatsForPos($pos, $table),
        ]);
    }

    public function split(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'table' => ['required', 'string'],
            'id' => ['required', 'integer'],
            'orders' => ['required', 'array', 'min:2'],
            'orders.*.po' => ['required', 'string', 'max:50'],
            'orders.*.qty' => ['required', 'numeric', 'min:0'],
            'orders.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'orders.*.additional' => ['nullable', 'numeric'],
        ]);

        $table = $validated['table'];

        if (!$this->isDuluxTableName($table) || !Schema::hasTable($table)) {
            return redirect()
                ->route('admin.dulux-order-pricing.index')
                ->with('dulux_split_error', 'Invalid DULUX table.');
        }

        $row = DB::table($table)->where('id', $validated['id'])->first();

        if (!$row) {
            return redirect()
                ->route('admin.dulux-order-pricing.index')
                ->with('dulux_split_error', 'DULUX row not found.');
        }

        $parts = $this->combinedPoParts($row->po);

        if (count($parts) < 2) {
            return redirect()
                ->route('admin.dulux-order-pricing.index', ['table' => $table])
                ->with('dulux_split_error', 'This PO is not a combined order.');
        }

        $orders = [];
        foreach ($validated['orders'] as $order) {
            $po = $this->normalizePo($order['po']);
            $qty = round((float) $order['qty'], 4);
            $unitCost = round((float) $order['unit_cost'], 6);
            $additional = round((float) ($order['additional'] ?? 0), 4);
            $unitPriceTotal = round($qty * $unitCost, 4);

            if ($po === '' || !in_array($po, $parts, true)) {
                return redirect()
                    ->route('admin.dulux-order-pricing.index', ['table' => $table])
                    ->with('dulux_split_error', 'Split orders must match the combined PO numbers.');
            }

            $orders[] = [
                'po' => $po,
                'qty' => $qty,
                'unit_cost' => $unitCost,
                'unit_price_total' => $unitPriceTotal,
                'additional' => $additional,
                'total' => round($unitPriceTotal + $additional, 4),
            ];
        }

        $submittedPos = array_column($orders, 'po');
        sort($submittedPos);
        $expectedPos = $parts;
        sort($expectedPos);

        if ($submittedPos !== $expectedPos) {
            return redirect()
                ->route('admin.dulux-order-pricing.index', ['table' => $table])
                ->with('dulux_split_error', 'Please enter qty and unit cost for every order in the combined PO.');
        }

        DB::table(self::SPLIT_TABLE)->updateOrInsert(
            [
                'table_name' => $table,
                'original_po' => $row->po,
            ],
            [
                'source_file' => $row->source_file ?? null,
                'original_row_id' => $row->id,
                'splits' => json_encode($orders, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return redirect()
            ->route('admin.dulux-order-pricing.index', ['table' => $table, 'po' => '', 'non_numeric_po' => 1])
            ->with('dulux_split_result', 'Combined PO ' . $row->po . ' split into ' . count($orders) . ' order rows. Run Update DULUX Combines to refresh combined totals.');
    }

    public function unsplit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'table' => ['required', 'string'],
            'original_po' => ['required', 'string'],
        ]);

        $table = $validated['table'];

        if (!$this->isDuluxTableName($table)) {
            return redirect()
                ->route('admin.dulux-order-pricing.index')
                ->with('dulux_split_error', 'Invalid DULUX table.');
        }

        DB::table(self::SPLIT_TABLE)
            ->where('table_name', $table)
            ->where('original_po', $validated['original_po'])
            ->delete();

        return redirect()
            ->route('admin.dulux-order-pricing.index', ['table' => $table, 'po' => $validated['original_po']])
            ->with('dulux_split_result', 'Split removed for PO ' . $validated['original_po'] . '. Run Update DULUX Combines to refresh combined totals.');
    }

    public function updateRunningMeter(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'table' => ['required', 'string'],
            'id' => ['required', 'integer'],
            'qty' => ['required', 'numeric', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'additional' => ['nullable', 'numeric'],
            'verified' => ['nullable'],
        ]);

        $table = $validated['table'];

        if (!$this->isDuluxTableName($table) || !Schema::hasTable($table)) {
            return redirect()
                ->route('admin.dulux-order-pricing.index')
                ->with('dulux_running_meter_error', 'Invalid DULUX table.');
        }

        $row = DB::table($table)->where('id', $validated['id'])->first();

        if (!$row) {
            return redirect()
                ->route('admin.dulux-order-pricing.index', ['table' => $table])
                ->with('dulux_running_meter_error', 'DULUX row not found.');
        }

        $po = $this->normalizePo($row->po);
        $runningMeterPos = $this->runningMeterPosMap();

        if ($po === '' || $this->isCombinedPo($row->po) || !isset($runningMeterPos[$po])) {
            return redirect()
                ->route('admin.dulux-order-pricing.index', ['table' => $table, 'running_meter_products' => 1])
                ->with('dulux_running_meter_error', 'Qty and unit price can only be updated for running meter products.');
        }

        $qty = round((float) $validated['qty'], 4);
        $unitCost = round((float) $validated['unit_cost'], 6);
        $additional = round((float) ($validated['additional'] ?? 0), 4);
        $unitPriceTotal = round($qty * $unitCost, 4);

        $this->ensureRunningMeterUpdateTable();

        DB::table(self::RUNNING_METER_TABLE)->updateOrInsert(
            [
                'table_name' => $table,
                'original_po' => $row->po,
            ],
            [
                'source_file' => $row->source_file ?? null,
                'original_row_id' => $row->id,
                'qty' => $qty,
                'unit_cost' => $unitCost,
                'unit_price_total' => $unitPriceTotal,
                'additional' => $additional,
                'total' => round($unitPriceTotal + $additional, 4),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        if ($request->boolean('verified')) {
            $this->upsertRowVerification($table, (int) $row->id, $row->po, true);
        }

        return redirect()
            ->route('admin.dulux-order-pricing.index', [
                'table' => $table,
                'po' => $row->po,
                'running_meter_products' => 1,
            ])
            ->with('dulux_running_meter_result', 'Updated qty and unit price for running meter PO ' . $row->po . '. Run Update DULUX Combines to refresh combined totals.');
    }

    public function resetRunningMeter(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'table' => ['required', 'string'],
            'original_po' => ['required', 'string'],
        ]);

        $table = $validated['table'];

        if (!$this->isDuluxTableName($table)) {
            return redirect()
                ->route('admin.dulux-order-pricing.index')
                ->with('dulux_running_meter_error', 'Invalid DULUX table.');
        }

        $this->ensureRunningMeterUpdateTable();

        DB::table(self::RUNNING_METER_TABLE)
            ->where('table_name', $table)
            ->where('original_po', $validated['original_po'])
            ->delete();

        return redirect()
            ->route('admin.dulux-order-pricing.index', [
                'table' => $table,
                'po' => $validated['original_po'],
                'running_meter_products' => 1,
            ])
            ->with('dulux_running_meter_result', 'Running meter update removed for PO ' . $validated['original_po'] . '. Run Update DULUX Combines to refresh combined totals.');
    }

    public function setVerification(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'verified' => ['required'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*' => ['required', 'string'],
        ]);

        $verified = $this->requestWantsVerified($validated['verified']);
        $updated = 0;

        foreach ($validated['rows'] as $rowKey) {
            $parsed = $this->parseVerificationKey((string) $rowKey);
            if (!$parsed) {
                continue;
            }

            $this->upsertRowVerification(
                $parsed['table'],
                $parsed['id'],
                $parsed['po'],
                $verified
            );
            $updated++;
        }

        $redirectParams = $this->compactIndexParams([
            'table' => $request->input('return_table', 'all'),
            'po' => $request->input('return_po', ''),
            'dimensions' => $request->input('return_dimensions', ''),
            'po_type' => $request->input('return_po_type', 'all'),
            'product_type' => $request->input('return_product_type', 'all'),
            'verification' => $request->input('return_verification', 'all'),
            'row_type' => $request->input('return_row_type', 'all'),
            'subcategory' => $request->input('return_subcategory', 'all'),
        ]);

        $status = $verified ? 'verified' : 'unverified';

        return redirect()
            ->route('admin.dulux-order-pricing.index', $redirectParams)
            ->with('dulux_verify_result', 'Marked ' . $updated . ' row' . ($updated === 1 ? '' : 's') . ' as ' . $status . '.');
    }

    private function sourceFiles(): Collection
    {
        $directory = public_path(self::SOURCE_DIR);
        if (!File::isDirectory($directory)) {
            return collect();
        }

        return collect(File::files($directory))
            ->filter(function ($file) {
                return preg_match('/^(\d{4})_(\d{2})\.(csv|xls|xlsx)$/i', $file->getFilename());
            })
            ->map(function ($file) {
                preg_match('/^(\d{4})_(\d{2})\.(csv|xls|xlsx)$/i', $file->getFilename(), $matches);
                $year = (int) $matches[1];
                $month = (int) $matches[2];
                $table = self::TABLE_PREFIX . $matches[1] . '_' . $matches[2];

                return [
                    'name' => $file->getFilename(),
                    'path' => $file->getPathname(),
                    'extension' => strtolower($file->getExtension()),
                    'year' => $year,
                    'month' => $month,
                    'table' => $table,
                    'imported' => Schema::hasTable($table),
                ];
            })
            ->sortBy('name')
            ->values();
    }

    private function importedTables(): Collection
    {
        $database = DB::getDatabaseName();

        return DB::table('information_schema.tables')
            ->where('table_schema', $database)
            ->where('table_name', 'like', self::TABLE_PREFIX . '%')
            ->pluck('table_name')
            ->filter(function ($table) {
                return $this->isDuluxTableName($table);
            })
            ->sortDesc()
            ->values();
    }

    private function selectedTable(Request $request, Collection $tables): string
    {
        $requestedTable = (string) $request->input('table', 'all');

        if ($requestedTable === 'all' || $requestedTable === '') {
            return 'all';
        }

        if ($this->isDuluxTableName($requestedTable) && $tables->contains($requestedTable)) {
            return $requestedTable;
        }

        return 'all';
    }

    private function pricingRows(
        string $table,
        Collection $tables,
        string $searchPo,
        string $poType = 'all',
        array $advancedFilters = []
    ): Collection {
        if ($table === 'all') {
            return $tables
                ->flatMap(function ($monthlyTable) use (
                    $searchPo,
                    $poType,
                    $advancedFilters
                ) {
                    return $this->pricingRowsForTable(
                        $monthlyTable,
                        $searchPo,
                        $poType,
                        $advancedFilters
                    );
                })
                ->sort(function ($a, $b) {
                    if ((int) $a->year !== (int) $b->year) {
                        return (int) $b->year <=> (int) $a->year;
                    }

                    if ((int) $a->month !== (int) $b->month) {
                        return (int) $b->month <=> (int) $a->month;
                    }

                    return strnatcasecmp((string) $a->po, (string) $b->po);
                })
                ->values();
        }

        return $this->pricingRowsForTable(
            $table,
            $searchPo,
            $poType,
            $advancedFilters
        );
    }

    private function pricingRowsForTable(
        string $table,
        string $searchPo,
        string $poType = 'all',
        array $advancedFilters = []
    ): Collection {
        if (!$this->isDuluxTableName($table) || !Schema::hasTable($table)) {
            return collect();
        }

        $select = [
            'id',
            'po',
            'qty',
            'unit_cost',
            'unit_price_total',
            'total',
            'year',
            'month',
            'source_file',
            'merged_rows',
            DB::raw("'" . $table . "' as table_name"),
        ];

        $hasRawRows = Schema::hasColumn($table, 'raw_rows');

        if ($hasRawRows) {
            $select[] = 'raw_rows';
        } else {
            $select[] = DB::raw("'[]' as raw_rows");
        }

        $query = DB::table($table)->select($select)->orderBy('po');

        if ($searchPo !== '') {
            $query->where(function ($q) use ($searchPo, $hasRawRows) {
                $q->where('po', 'like', '%' . $searchPo . '%');

                if ($hasRawRows) {
                    $q->orWhere('raw_rows', 'like', '%' . $searchPo . '%');
                }
            });
        }

        $rows = $query->get();

        if ($poType === 'non_numeric') {
            $rows = $rows
                ->filter(fn($row) => !is_numeric(trim((string) $row->po)))
                ->values();
        } elseif ($poType === 'numeric') {
            $rows = $rows
                ->filter(fn($row) => is_numeric(trim((string) $row->po)))
                ->values();
        }

        foreach ($advancedFilters as $filter) {
            $rows = $rows->filter(function ($row) use ($filter) {
                $actual = $row->{$filter['column']} ?? null;
                $expected = $filter['value'];

                switch ($filter['condition']) {
                    case 'contains':
                        return stripos((string) $actual, $expected) !== false;
                    case 'equal':
                        return is_numeric($actual) && is_numeric($expected)
                            ? (float) $actual == (float) $expected
                            : strcasecmp(trim((string) $actual), $expected) === 0;
                    case 'greater_than':
                        return is_numeric($actual) && is_numeric($expected)
                            && (float) $actual > (float) $expected;
                    case 'less_than':
                        return is_numeric($actual) && is_numeric($expected)
                            && (float) $actual < (float) $expected;
                }

                return false;
            })->values();
        }

        return $rows;
    }

    private function expandSplitPricingRows(Collection $rows): Collection
    {
        $this->ensureSplitTable();

        $splits = DB::table(self::SPLIT_TABLE)
            ->get()
            ->keyBy(function ($split) {
                return $split->table_name . '|' . $split->original_po;
            });

        if ($splits->isEmpty()) {
            return $rows->map(function ($row) {
                $row->is_split = false;
                $row->split_from = null;
                $row->can_split = $this->isCombinedPo($row->po ?? '');
                return $row;
            })->values();
        }

        $expanded = collect();

        foreach ($rows as $row) {
            $key = ($row->table_name ?? '') . '|' . ($row->po ?? '');
            $split = $splits->get($key);
            $parts = json_decode($split->splits ?? '[]', true);

            if (!$split || !is_array($parts) || count($parts) < 2) {
                $row->is_split = false;
                $row->split_from = null;
                $row->can_split = $this->isCombinedPo($row->po ?? '');
                $expanded->push($row);
                continue;
            }

            foreach ($parts as $index => $part) {
                $child = clone $row;
                $child->po = $this->normalizePo($part['po'] ?? '');
                $child->qty = round((float) ($part['qty'] ?? 0), 4);
                $child->unit_cost = round((float) ($part['unit_cost'] ?? 0), 6);
                $child->unit_price_total = round((float) ($part['unit_price_total'] ?? ($child->qty * $child->unit_cost)), 4);
                $child->total = round((float) ($part['total'] ?? ($child->unit_price_total + ($part['additional'] ?? 0))), 4);
                $child->is_split = true;
                $child->split_from = $row->po;
                $child->can_split = false;
                $child->is_split_primary = $index === 0;
                $child->split_additional = round((float) ($part['additional'] ?? 0), 4);
                $child->original_qty = $row->qty;
                $child->original_unit_cost = $row->unit_cost;
                $child->original_total = $row->total;
                $child->split_parts = $parts;
                $expanded->push($child);
            }
        }

        return $expanded->values();
    }

    private function applyRunningMeterUpdates(Collection $rows): Collection
    {
        $this->ensureRunningMeterUpdateTable();
        $runningMeterPos = $this->runningMeterPosMap();
        $updates = DB::table(self::RUNNING_METER_TABLE)
            ->get()
            ->keyBy(function ($update) {
                return $update->table_name . '|' . $update->original_po;
            });

        return $rows->map(function ($row) use ($runningMeterPos, $updates) {
            $po = $this->normalizePo($row->po ?? '');
            $row->is_running_meter = isset($runningMeterPos[$po]);
            $row->can_update_running_meter = !empty($row->is_running_meter)
                && empty($row->is_split)
                && empty($row->can_split);
            $row->is_running_meter_updated = false;
            $row->running_meter_additional = 0;

            $update = $updates->get(($row->table_name ?? '') . '|' . ($row->po ?? ''));
            if ($update && !empty($row->can_update_running_meter)) {
                $row->original_qty = $row->qty;
                $row->original_unit_cost = $row->unit_cost;
                $row->original_total = $row->total;
                $row->qty = round((float) $update->qty, 4);
                $row->unit_cost = round((float) $update->unit_cost, 6);
                $row->unit_price_total = round((float) $update->unit_price_total, 4);
                $row->total = round((float) $update->total, 4);
                $row->running_meter_additional = round((float) $update->additional, 4);
                $row->is_running_meter_updated = true;
            }

            return $row;
        })->values();
    }

    private function applyRowVerifications(Collection $rows): Collection
    {
        $this->ensureVerificationTable();
        $map = [];

        foreach (DB::table(self::VERIFICATION_TABLE)->get() as $item) {
            $map[$this->verificationKey($item->table_name, (int) $item->original_row_id, $item->po)] = (int) $item->verified === 1;
        }

        return $rows->map(function ($row) use ($map) {
            $key = $this->verificationKey($row->table_name ?? '', (int) ($row->id ?? 0), $row->po ?? '');
            $row->verification_key = $key;
            $row->is_verified = !empty($map[$key]);

            return $row;
        })->values();
    }

    private function applyViewFilters(
        Collection $rows,
        string $productType,
        string $verificationFilter,
        string $rowType,
        string $categoryFilter = 'all',
        string $searchDimensions = ''
    ): Collection {
        $searchDimensionParts = $this->parseDimensionParts($searchDimensions);

        return $rows->filter(function ($row) use (
            $productType,
            $verificationFilter,
            $rowType,
            $categoryFilter,
            $searchDimensionParts
        ) {
            if ($productType === 'running_meter' && empty($row->is_running_meter)) {
                return false;
            }

            if ($productType === 'non_running_meter' && !empty($row->is_running_meter)) {
                return false;
            }

            if ($verificationFilter === 'verified' && empty($row->is_verified)) {
                return false;
            }

            if ($verificationFilter === 'unverified' && !empty($row->is_verified)) {
                return false;
            }

            if ($rowType === 'split' && empty($row->is_split)) {
                return false;
            }

            if ($rowType === 'combined' && empty($row->can_split)) {
                return false;
            }

            if ($rowType === 'running_meter_updated' && empty($row->is_running_meter_updated)) {
                return false;
            }

            if ($categoryFilter !== 'all') {
                $categoryIds = array_map('intval', $row->product_category_ids ?? []);
                if (!in_array((int) $categoryFilter, $categoryIds, true)) {
                    return false;
                }
            }

            if ($searchDimensionParts !== []) {
                if (!$this->rowMatchesExactDimensions((string) ($row->dimensions ?? ''), $searchDimensionParts)) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    /**
     * Parse "4 x 6", "4x6", "4 × 6" into exact whole parts: ["4", "6"].
     *
     * @return list<string>
     */
    private function parseDimensionParts(string $dimensions): array
    {
        $dimensions = trim($dimensions);
        if ($dimensions === '') {
            return [];
        }

        $normalized = preg_replace('/[×xX]+/', ' x ', $dimensions);
        $normalized = preg_replace('/\s+/', ' ', (string) $normalized);
        $parts = preg_split('/\s+x\s+/i', trim((string) $normalized)) ?: [];

        $out = [];
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part !== '') {
                $out[] = $part;
            }
        }

        return $out;
    }

    /**
     * Exact whole-value match only: "4 x 6" matches "4 x 6", not "5.4 x 61.4".
     * Rows may store multiple dimension sets joined by " | ".
     *
     * @param  list<string>  $searchParts
     */
    private function rowMatchesExactDimensions(string $rowDimensions, array $searchParts): bool
    {
        if ($searchParts === [] || trim($rowDimensions) === '') {
            return false;
        }

        foreach (preg_split('/\s*\|\s*/', $rowDimensions) ?: [] as $candidate) {
            $candidateParts = $this->parseDimensionParts((string) $candidate);
            if ($candidateParts !== [] && $candidateParts === $searchParts) {
                return true;
            }
        }

        return false;
    }

    private function filterCountsFromRows(Collection $rows): array
    {
        return [
            'all' => $rows->count(),
            'running_meter' => $rows->filter(fn($row) => !empty($row->is_running_meter))->count(),
            'non_running_meter' => $rows->filter(fn($row) => empty($row->is_running_meter))->count(),
            'verified' => $rows->filter(fn($row) => !empty($row->is_verified))->count(),
            'unverified' => $rows->filter(fn($row) => empty($row->is_verified))->count(),
            'split' => $rows->filter(fn($row) => !empty($row->is_split))->count(),
            'combined' => $rows->filter(fn($row) => !empty($row->can_split))->count(),
            'running_meter_updated' => $rows->filter(fn($row) => !empty($row->is_running_meter_updated))->count(),
        ];
    }

    private function normalizeCategoryFilter($value, Collection $fileTypes): string
    {
        $value = trim((string) $value);
        if ($value === '' || strtolower($value) === 'all') {
            return 'all';
        }

        $allowed = $fileTypes->pluck('id')->map(function ($id) {
            return (string) (int) $id;
        })->all();

        return in_array($value, $allowed, true) ? $value : 'all';
    }

    private function categoryCountsFromRows(Collection $rows): array
    {
        $counts = [];

        foreach ($rows as $row) {
            foreach ($row->product_category_ids ?? [] as $id) {
                $id = (int) $id;
                $counts[$id] = ($counts[$id] ?? 0) + 1;
            }
        }

        return $counts;
    }

    /**
     * Look up each numeric PO as an ERP order number and attach its product sub category.
     */
    private function attachProductCategories(Collection $rows): Collection
    {
        if ($rows->isEmpty()) {
            return $rows;
        }

        $refIds = [];
        $partsByKey = [];

        foreach ($rows as $key => $row) {
            $parts = $this->combinedPoParts((string) ($row->po ?? ''));
            if ($parts === []) {
                $single = $this->normalizePo($row->po ?? '');
                $parts = $single === '' ? [] : [$single];
            }

            $numeric = [];
            foreach ($parts as $part) {
                if (!is_numeric($part)) {
                    continue;
                }
                $numeric[] = $this->normalizePo($part);
                $refIds[] = (int) $part;
            }

            $partsByKey[$key] = $numeric;
        }

        $grouped = collect();
        $refIds = array_values(array_unique($refIds));

        foreach (array_chunk($refIds, 1000) as $chunk) {
            if ($chunk === []) {
                continue;
            }

            $batch = UsCustomerOrder::query()
                ->select(['id', 'ref_order_id', 'job_date', 'image', 'dimension'])
                ->with([
                    'usOrderImg:id,img_name,dimension_name',
                ])
                ->whereIn('ref_order_id', $chunk)
                ->get();

            $grouped = $grouped->concat($batch);
        }

        $grouped = $grouped->groupBy(function ($order) {
            return $this->normalizePo($order->ref_order_id);
        });

        return $rows->map(function ($row, $key) use ($partsByKey, $grouped) {
            $names = [];
            $ids = [];
            $dimensions = [];
            $yearMonth = $this->duluxTableYearMonth((string) ($row->table_name ?? ''));

            foreach ($partsByKey[$key] ?? [] as $po) {
                $group = $grouped->get($po);
                if (!$group || $group->isEmpty()) {
                    $group = $grouped->get((string) (int) $po);
                }
                if (!$group || $group->isEmpty()) {
                    continue;
                }

                $order = $this->pickOrderForPo($group, $yearMonth);
                if (!$order) {
                    continue;
                }

                $dimensionText = $this->dimensionsForCustomerOrder($order);
                if ($dimensionText !== null && $dimensionText !== '' && !in_array($dimensionText, $dimensions, true)) {
                    $dimensions[] = $dimensionText;
                }

                $subcategory = $order->usOrderImg;
                if (!$subcategory || empty($subcategory->id)) {
                    continue;
                }

                $id = (int) $subcategory->id;
                if (isset($ids[$id])) {
                    continue;
                }

                $ids[$id] = $id;
                $names[$id] = $subcategory->img_name ?: ('Sub category ' . $id);
            }

            $row->product_category_ids = array_values($ids);
            $row->product_categories = array_values($names);
            $row->product_category = $names === [] ? null : implode(', ', $names);
            $row->product_category_missing = ($partsByKey[$key] ?? []) !== [] && $names === [];
            $row->dimensions = $dimensions === [] ? null : implode(' | ', $dimensions);

            return $row;
        })->values();
    }

    private function normalizeFilterChoice($value, array $allowed, string $default = 'all'): string
    {
        $value = strtolower(trim((string) $value));

        return in_array($value, $allowed, true) ? $value : $default;
    }

    private function compactIndexParams(array $params): array
    {
        $out = [];

        foreach ($params as $key => $value) {
            if ($value === null || $value === '' || $value === false) {
                continue;
            }

            if (
                in_array($key, ['table', 'po_type', 'product_type', 'verification', 'row_type', 'subcategory'], true)
                && $value === 'all'
            ) {
                continue;
            }

            $out[$key] = $value;
        }

        return $out;
    }

    private function verificationKey(string $table, int $rowId, $po): string
    {
        return $table . '|' . $rowId . '|' . $this->normalizePo($po);
    }

    private function parseVerificationKey(string $key): ?array
    {
        $parts = explode('|', $key, 3);
        if (count($parts) !== 3) {
            return null;
        }

        $table = $parts[0];
        $id = (int) $parts[1];
        $po = $this->normalizePo($parts[2]);

        if (!$this->isDuluxTableName($table) || $id <= 0 || $po === '') {
            return null;
        }

        return [
            'table' => $table,
            'id' => $id,
            'po' => $po,
        ];
    }

    private function requestWantsVerified($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtolower(trim((string) $value));

        return in_array($normalized, ['1', 'true', 'yes', 'on', 'verified'], true);
    }

    private function upsertRowVerification(string $table, int $rowId, $po, bool $verified): void
    {
        $this->ensureVerificationTable();
        $normalizedPo = $this->normalizePo($po);

        if (!$this->isDuluxTableName($table) || $rowId <= 0 || $normalizedPo === '') {
            return;
        }

        DB::table(self::VERIFICATION_TABLE)->updateOrInsert(
            [
                'table_name' => $table,
                'original_row_id' => $rowId,
                'po' => $normalizedPo,
            ],
            [
                'verified' => $verified ? 1 : 0,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    private function runningMeterPosMap(): array
    {
        if ($this->runningMeterPosCache !== null) {
            return $this->runningMeterPosCache;
        }

        $this->runningMeterPosCache = UsCustomerOrder::query()
            ->whereIn('image', rollProductIds())
            ->pluck('ref_order_id')
            ->map(function ($refOrderId) {
                return $this->normalizePo($refOrderId);
            })
            ->filter()
            ->unique()
            ->flip()
            ->all();

        return $this->runningMeterPosCache;
    }

    private function combinedPoParts(string $po): array
    {
        $parts = preg_split('/\s*\+\s*/', trim($po)) ?: [];

        return array_values(array_filter(array_map(function ($part) {
            return $this->normalizePo($part);
        }, $parts)));
    }

    private function orderStatsForPos(array $pos, string $table): array
    {
        $stats = [];
        foreach ($pos as $po) {
            $stats[$po] = [
                'order_qty' => null,
                'customer_qty' => null,
                'packed_qty' => null,
                'dimensions' => null,
                'width' => null,
                'height' => null,
                'gusset' => null,
                'product' => null,
                'subcategory' => null,
                'material' => null,
                'finishes' => null,
                'microns' => null,
            ];
        }

        $refIds = [];
        foreach ($pos as $po) {
            if (is_numeric($po)) {
                $refIds[] = (int) $po;
            }
        }

        if ($refIds === []) {
            return $stats;
        }

        $orders = UsCustomerOrder::query()
            ->select($this->orderStatsSelectColumns())
            ->with([
                'sku_name_all:id,order_id',
                'packingLists.packingDetail.skus:id,detail_id,sku_id,qty,no_of_ctn',
                'usOrderImg:id,img_name,dimension_name,type',
                'detail.material:id,product_name',
                'order_takingDetail.material:id,product_name',
            ])
            ->whereIn('ref_order_id', array_values(array_unique($refIds)))
            ->get();

        $yearMonth = $this->duluxTableYearMonth($table);
        $grouped = $orders->groupBy(function ($order) {
            return $this->normalizePo($order->ref_order_id);
        });

        $picked = [];
        foreach ($pos as $po) {
            $group = $grouped->get($po);
            if (!$group || $group->isEmpty()) {
                $group = $grouped->get((string) (int) $po);
            }
            if (!$group || $group->isEmpty()) {
                continue;
            }

            $order = $this->pickOrderForPo($group, $yearMonth);
            if ($order) {
                $picked[$po] = $order;
            }
        }

        $finishNamesByOrderId = $this->finishNamesByOrderId(
            collect($picked)->pluck('id')->filter()->unique()->values()->all()
        );

        foreach ($picked as $po => $order) {
            $stats[$po] = array_merge(
                [
                    'order_qty' => $this->orderQtyForCustomerOrder($order),
                    'customer_qty' => $this->customerQtyForCustomerOrder($order),
                    'packed_qty' => $this->packedQtyForCustomerOrder($order),
                ],
                $this->orderDisplayFieldsForCustomerOrder(
                    $order,
                    $finishNamesByOrderId[(int) $order->id] ?? ''
                )
            );
        }

        return $stats;
    }

    private function duluxTableYearMonth(string $table): ?array
    {
        if (preg_match('/^dulux_(\d{4})_(\d{2})$/', $table, $matches) !== 1) {
            return null;
        }

        return [(int) $matches[1], (int) $matches[2]];
    }

    private function pickOrderForPo(Collection $orders, ?array $yearMonth): ?UsCustomerOrder
    {
        if ($yearMonth) {
            [$year, $month] = $yearMonth;
            $inMonth = $orders->first(function ($order) use ($year, $month) {
                if (!$order->job_date) {
                    return false;
                }

                $date = Carbon::parse($order->job_date);

                return (int) $date->year === $year && (int) $date->month === $month;
            });

            if ($inMonth) {
                return $inMonth;
            }
        }

        return $orders->sortByDesc('id')->first();
    }

    private function orderQtyForCustomerOrder(UsCustomerOrder $order): float
    {
        return $this->sumJsonQty($order->sku_qty);
    }

    private function customerQtyForCustomerOrder(UsCustomerOrder $order): float
    {
        return $this->sumJsonQty($order->customer_qty);
    }

    private function sumJsonQty($value): float
    {
        $quantities = json_decode((string) $value, true);

        return is_array($quantities)
            ? array_sum(array_map('floatval', $quantities))
            : 0.0;
    }

    private function packedQtyForCustomerOrder(UsCustomerOrder $order): float
    {
        $skuIds = $order->sku_name_all->pluck('id');

        return (float) $order->packingLists->sum(function ($packingList) use ($skuIds) {
            return collect($packingList->packingDetail)->sum(function ($detail) use ($skuIds) {
                return collect($detail->skus)->whereIn('sku_id', $skuIds)->sum(function ($sku) {
                    return (float) $sku->qty * (float) $sku->no_of_ctn;
                });
            });
        });
    }

    private function orderStatsSelectColumns(): array
    {
        $columns = ['id', 'ref_order_id', 'sku_qty', 'job_date', 'dimension', 'image'];

        if (Schema::hasColumn('us_customer_order', 'customer_qty')) {
            $columns[] = 'customer_qty';
        }

        if (Schema::hasColumn('us_customer_order', 'thickness_micro')) {
            $columns[] = 'thickness_micro';
        }

        return $columns;
    }

    private function finishNamesByOrderId(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }

        $rows = DB::table('us_customer_order_finishs as of')
            ->leftJoin('finishing_options as fo', 'fo.id', '=', 'of.finish_id')
            ->whereIn('of.order_id', $orderIds)
            ->whereNotIn('of.finish_id', notPriceDependentFinishesForMylar())
            ->get(['of.order_id', 'fo.name']);

        $names = [];
        foreach ($rows as $row) {
            $orderId = (int) $row->order_id;
            $name = trim((string) ($row->name ?? ''));
            if ($name === '') {
                continue;
            }
            if (!isset($names[$orderId])) {
                $names[$orderId] = [];
            }
            $names[$orderId][$name] = $name;
        }

        return array_map(function ($orderNames) {
            return implode(', ', array_values($orderNames));
        }, $names);
    }

    private function orderDisplayFieldsForCustomerOrder(UsCustomerOrder $order, string $finishNames): array
    {
        $detail = $order->detail ?: $order->order_takingDetail->first();
        $material = optional(optional($detail)->material)->product_name
            ?: optional(optional($order->order_takingDetail->first())->material)->product_name;

        if ($finishNames === '') {
            $ignoredFinishNames = array_map(function ($name) {
                return strtolower(trim((string) $name));
            }, DB::table('finishing_options')
                ->whereIn('id', notPriceDependentFinishesForMylar())
                ->pluck('name')
                ->all());

            $extraFinishes = json_decode((string) optional($detail)->extra_finishes, true);
            if (is_array($extraFinishes)) {
                $finishNames = implode(', ', array_values(array_filter(array_map('strval', $extraFinishes), function ($name) use ($ignoredFinishNames) {
                    $name = trim((string) $name);
                    return $name !== '' && !in_array(strtolower($name), $ignoredFinishNames, true);
                })));
            } elseif (is_string(optional($detail)->extra_finishes) && trim((string) $detail->extra_finishes) !== '') {
                $name = trim((string) $detail->extra_finishes);
                $finishNames = in_array(strtolower($name), $ignoredFinishNames, true) ? '' : $name;
            }
        }

        $microns = $order->thickness_micro;
        if ($microns === null || $microns === '') {
            $microns = optional($detail)->thickness_micro;
        }

        $dimensionParts = $this->namedDimensionsForCustomerOrder($order);

        return [
            'dimensions' => $this->dimensionsForCustomerOrder($order),
            'width' => $dimensionParts['width'],
            'height' => $dimensionParts['height'],
            'gusset' => $dimensionParts['gusset'],
            'product' => optional($order->usOrderImg)->img_name,
            'subcategory' => optional($order->usOrderImg)->img_name,
            'material' => $material,
            'finishes' => $finishNames !== '' ? $finishNames : null,
            'microns' => ($microns === null || $microns === '') ? null : (string) $microns,
        ];
    }

    private function namedDimensionsForCustomerOrder(UsCustomerOrder $order): array
    {
        $values = json_decode((string) $order->dimension, true);
        $names = json_decode((string) optional($order->usOrderImg)->dimension_name, true);
        $parts = [
            'width' => null,
            'height' => null,
            'gusset' => null,
        ];

        if (!is_array($values)) {
            return $parts;
        }

        $names = is_array($names) ? $names : [];
        $findIndex = function (array $keywords) use ($names) {
            foreach ($names as $index => $name) {
                if (in_array(strtolower(trim((string) $name)), $keywords, true)) {
                    return $index;
                }
            }

            return false;
        };

        $wIndex = $findIndex(['w', 'width']);
        $hIndex = $findIndex(['h', 'height']);
        $gIndex = $findIndex(['g', 'gusset', 'guzzet']);

        $parts['width'] = ($wIndex !== false && isset($values[$wIndex])) ? $values[$wIndex] : null;
        $parts['height'] = ($hIndex !== false && isset($values[$hIndex])) ? $values[$hIndex] : null;
        $parts['gusset'] = ($gIndex !== false && isset($values[$gIndex])) ? $values[$gIndex] : null;

        return $parts;
    }

    private function dimensionsForCustomerOrder(UsCustomerOrder $order): ?string
    {
        $values = json_decode((string) $order->dimension, true);
        if (!is_array($values)) {
            $text = trim((string) ($order->dimension_view ?? ''));
            return $text !== '' ? $text : null;
        }

        $parts = [];
        foreach ($values as $value) {
            $part = trim((string) $value);
            if ($part !== '') {
                $parts[] = $part;
            }
        }

        return $parts === [] ? null : implode(' x ', $parts);
    }

    private function isCombinedPo(string $po): bool
    {
        return count($this->combinedPoParts($po)) > 1;
    }

    private function normalizeAdvancedFilters($filters): array
    {
        $allowedColumns = [
            'po',
            'qty',
            'unit_cost',
            'unit_price_total',
            'total',
            'year',
            'month',
            'source_file',
            'merged_rows',
        ];
        $allowedConditions = ['contains', 'equal', 'greater_than', 'less_than'];

        if (!is_array($filters)) {
            return [];
        }

        return collect($filters)
            ->take(10)
            ->map(function ($filter) use ($allowedColumns, $allowedConditions) {
                $column = is_array($filter) ? (string) ($filter['column'] ?? '') : '';
                $condition = is_array($filter) ? (string) ($filter['condition'] ?? '') : '';
                $value = is_array($filter) ? trim((string) ($filter['value'] ?? '')) : '';

                if (
                    !in_array($column, $allowedColumns, true)
                    || !in_array($condition, $allowedConditions, true)
                    || $value === ''
                ) {
                    return null;
                }

                return compact('column', 'condition', 'value');
            })
            ->filter()
            ->values()
            ->all();
    }

    private function summaryFromRows(Collection $rows): array
    {
        return [
            'orders' => $rows->count(),
            'qty' => $rows->sum(function ($row) {
                return (float) $row->qty;
            }),
            'total' => $rows->sum(function ($row) {
                return (float) $row->total;
            }),
            'merged_rows' => $rows->sum(function ($row) {
                return (int) $row->merged_rows;
            }),
            'verified' => $rows->filter(fn($row) => !empty($row->is_verified))->count(),
            'unverified' => $rows->filter(fn($row) => empty($row->is_verified))->count(),
            'running_meter' => $rows->filter(fn($row) => !empty($row->is_running_meter))->count(),
            'non_running_meter' => $rows->filter(fn($row) => empty($row->is_running_meter))->count(),
            'split' => $rows->filter(fn($row) => !empty($row->is_split))->count(),
        ];
    }

    private function combineRows(): Collection
    {
        if (!Schema::hasTable(self::COMBINE_TABLE)) {
            return collect();
        }

        return DB::table(self::COMBINE_TABLE)->orderBy('po')->get();
    }

    private function combineSummaryFromRows(Collection $rows): array
    {
        return [
            'orders' => $rows->count(),
            'qty' => $rows->sum(function ($row) {
                return (float) $row->qty;
            }),
            'total_after' => $rows->sum(function ($row) {
                return (float) $row->total_after;
            }),
            'usd_total' => $rows->sum(function ($row) {
                return (float) $row->usd_total;
            }),
        ];
    }

    private function buildCombineRows(Collection $tables): array
    {
        $combined = [];
        $verifiedMap = $this->verifiedRowsMap();

        foreach ($tables as $table) {
            if (!$this->isDuluxTableName($table) || !Schema::hasTable($table)) {
                continue;
            }

            $hasRawRows = Schema::hasColumn($table, 'raw_rows');
            $select = ['id', 'po', 'qty', 'total', 'source_file'];
            $select[] = $hasRawRows ? 'raw_rows' : DB::raw("'[]' as raw_rows");

            foreach (DB::table($table)->select($select)->orderBy('po')->get() as $monthlyRow) {
                $po = $this->normalizePo($monthlyRow->po);
                $rowId = (int) ($monthlyRow->id ?? 0);

                if ($po === '' || $rowId <= 0) {
                    continue;
                }

                $splitParts = $this->splitPartsForMonthlyRow($table, $monthlyRow);

                if ($splitParts) {
                    foreach ($splitParts as $part) {
                        $childPo = $this->normalizePo($part['po'] ?? '');

                        if ($childPo === '' || !$this->isVerifiedCombineRow($verifiedMap, $table, $rowId, $childPo)) {
                            continue;
                        }

                        if (!array_key_exists($childPo, $combined)) {
                            $combined[$childPo] = $this->emptyCombineBucket($childPo);
                        }

                        $this->addSplitPartToCombineBucket(
                            $combined[$childPo],
                            $part,
                            $table,
                            $monthlyRow->source_file
                        );
                    }

                    continue;
                }

                if (!$this->isVerifiedCombineRow($verifiedMap, $table, $rowId, $po)) {
                    continue;
                }

                $runningMeterUpdate = $this->runningMeterUpdateForMonthlyRow($table, $monthlyRow);

                if ($runningMeterUpdate) {
                    if (!array_key_exists($po, $combined)) {
                        $combined[$po] = $this->emptyCombineBucket($po);
                    }

                    $this->addSplitPartToCombineBucket(
                        $combined[$po],
                        $runningMeterUpdate,
                        $table,
                        $monthlyRow->source_file
                    );

                    continue;
                }

                if (!array_key_exists($po, $combined)) {
                    $combined[$po] = $this->emptyCombineBucket($po);
                }

                $logs = json_decode($monthlyRow->raw_rows ?? '[]', true);

                if (is_array($logs) && count($logs)) {
                    foreach ($logs as $log) {
                        $this->addLogToCombineBucket($combined[$po], $log, $table, $monthlyRow->source_file);
                    }
                } else {
                    $this->addMonthlyFallbackToCombineBucket($combined[$po], $monthlyRow, $table);
                }
            }
        }

        $now = now();

        return collect($combined)
            ->map(function ($bucket) use ($now) {
                $qty = (float) $bucket['qty'];
                $totalBefore = (float) $bucket['total_before'];
                $additional = (float) $bucket['additional'];
                $adjustment = (float) $bucket['adjustment'];
                $totalAfter = $totalBefore + $additional + $adjustment;
                $unitCostBefore = $qty != 0.0 ? $totalBefore / $qty : 0.0;
                $unitCostAfter = $qty != 0.0 ? $totalAfter / $qty : 0.0;

                return [
                    'po' => $bucket['po'],
                    'qty' => round($qty, 4),
                    'unit_cost_before' => round($unitCostBefore, 6),
                    'total_total_before' => round($totalBefore, 4),
                    'additinal' => round($additional, 4),
                    'unit_cost_after' => round($unitCostAfter, 6),
                    'total_after' => round($totalAfter, 4),
                    'usd_unit_cost' => round($unitCostAfter / self::RMB_TO_USD_RATE, 6),
                    'usd_total' => round($totalAfter / self::RMB_TO_USD_RATE, 4),
                    'comments' => $this->combineComments($bucket),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->sortBy('po')
            ->values()
            ->all();
    }

    private function verifiedRowsMap(): array
    {
        $this->ensureVerificationTable();
        $map = [];

        foreach (DB::table(self::VERIFICATION_TABLE)->where('verified', 1)->get() as $item) {
            $map[$this->verificationKey($item->table_name, (int) $item->original_row_id, $item->po)] = true;
        }

        return $map;
    }

    private function isVerifiedCombineRow(array $verifiedMap, string $table, int $rowId, $po): bool
    {
        return !empty($verifiedMap[$this->verificationKey($table, $rowId, $po)]);
    }

    private function emptyCombineBucket(string $po): array
    {
        return [
            'po' => $po,
            'qty' => 0.0,
            'total_before' => 0.0,
            'additional' => 0.0,
            'adjustment' => 0.0,
            'product_rows' => 0,
            'additional_rows' => 0,
            'adjustment_rows' => 0,
            'fallback_rows' => 0,
            'tables' => [],
            'source_files' => [],
        ];
    }

    private function addLogToCombineBucket(array &$bucket, array $log, string $table, ?string $sourceFile): void
    {
        $qty = $this->toNumber($log['qty'] ?? null);
        $unitCost = $this->toNumber($log['unit_cost'] ?? null);
        $total = $this->toNumber($log['total'] ?? ($log['unit_price_total'] ?? null));

        if ($total === null && $qty !== null && $unitCost !== null) {
            $total = $qty * $unitCost;
        }

        if ($qty === null && $total === null) {
            return;
        }

        $bucket['tables'][$table] = true;

        if ($sourceFile) {
            $bucket['source_files'][$sourceFile] = true;
        }

        if ($this->isCombineAdditionalRow($qty, $unitCost, $total)) {
            $bucket['additional'] += (float) $total;
            $bucket['additional_rows']++;
            return;
        }

        if ($this->isCombineAdjustmentRow($qty, $unitCost, $total)) {
            $bucket['adjustment'] += (float) ($total ?? 0);
            $bucket['adjustment_rows']++;
            return;
        }

        $bucket['qty'] += (float) ($qty ?? 0);
        $bucket['total_before'] += (float) ($total ?? 0);
        $bucket['product_rows']++;
    }

    private function runningMeterUpdateForMonthlyRow(string $table, $monthlyRow): ?array
    {
        $this->ensureRunningMeterUpdateTable();

        if ($this->runningMeterUpdateCache === null) {
            $this->runningMeterUpdateCache = [];
            foreach (DB::table(self::RUNNING_METER_TABLE)->get() as $update) {
                $this->runningMeterUpdateCache[$update->table_name][$update->original_po] = $update;
            }
        }

        $update = $this->runningMeterUpdateCache[$table][$monthlyRow->po] ?? null;

        if (!$update) {
            return null;
        }

        return [
            'po' => $monthlyRow->po,
            'qty' => (float) $update->qty,
            'unit_cost' => (float) $update->unit_cost,
            'unit_price_total' => (float) $update->unit_price_total,
            'additional' => (float) $update->additional,
            'total' => (float) $update->total,
        ];
    }

    private function splitPartsForMonthlyRow(string $table, $monthlyRow): ?array
    {
        $this->ensureSplitTable();

        if ($this->splitCache === null) {
            $this->splitCache = [];
            foreach (DB::table(self::SPLIT_TABLE)->get() as $split) {
                $this->splitCache[$split->table_name][$split->original_po] = $split;
            }
        }

        $split = $this->splitCache[$table][$monthlyRow->po] ?? null;

        if (!$split) {
            return null;
        }

        $parts = json_decode($split->splits ?? '[]', true);

        return is_array($parts) && count($parts) > 1 ? $parts : null;
    }

    private function addSplitPartToCombineBucket(array &$bucket, array $part, string $table, ?string $sourceFile): void
    {
        $qty = (float) ($part['qty'] ?? 0);
        $unitPriceTotal = (float) ($part['unit_price_total'] ?? 0);
        $additional = (float) ($part['additional'] ?? 0);

        $bucket['qty'] += $qty;
        $bucket['total_before'] += $unitPriceTotal;
        $bucket['additional'] += $additional;
        $bucket['product_rows']++;
        $bucket['tables'][$table] = true;

        if ($additional != 0.0) {
            $bucket['additional_rows']++;
        }

        if ($sourceFile) {
            $bucket['source_files'][$sourceFile] = true;
        }
    }

    private function addMonthlyFallbackToCombineBucket(array &$bucket, $monthlyRow, string $table): void
    {
        $bucket['qty'] += (float) ($monthlyRow->qty ?? 0);
        $bucket['total_before'] += (float) ($monthlyRow->total ?? 0);
        $bucket['product_rows']++;
        $bucket['fallback_rows']++;
        $bucket['tables'][$table] = true;

        if (!empty($monthlyRow->source_file)) {
            $bucket['source_files'][$monthlyRow->source_file] = true;
        }
    }

    private function isCombineAdditionalRow(?float $qty, ?float $unitCost, ?float $total): bool
    {
        if ($qty === null || abs($qty - 1.0) > 0.0001) {
            return false;
        }

        if ($unitCost !== null && $unitCost > 1.0) {
            return true;
        }

        return $unitCost === null && $total !== null && $total > 1.0;
    }

    private function isCombineAdjustmentRow(?float $qty, ?float $unitCost, ?float $total): bool
    {
        if ($qty === null || abs($qty - 1.0) > 0.0001) {
            return false;
        }

        if ($unitCost !== null && $unitCost >= -1.0 && $unitCost <= 1.0) {
            return true;
        }

        if ($unitCost === null && $total !== null && $total >= -1.0 && $total <= 1.0) {
            return true;
        }

        return true;
    }

    private function combineComments(array $bucket): ?string
    {
        $comments = [];

        if ($bucket['additional_rows'] > 0) {
            $comments[] = 'Additional rows: ' . $bucket['additional_rows'];
        }

        if ($bucket['adjustment_rows'] > 0) {
            $comments[] = 'Qty 1 adjustment rows ignored from additional: ' . $bucket['adjustment_rows'];
        }

        if ($bucket['fallback_rows'] > 0) {
            $comments[] = 'Used monthly merged rows without raw logs: ' . $bucket['fallback_rows'];
        }

        if (count($bucket['tables']) > 1) {
            $comments[] = 'Merged tables: ' . implode(', ', array_keys($bucket['tables']));
        }

        return count($comments) ? implode(' | ', $comments) : null;
    }

    private function importSourceFile(array $file): array
    {
        $rows = $this->readRows($file['path'], $file['extension']);
        $header = $this->detectHeader($rows);
        $mergedRows = $this->mergeRows($rows, $header, $file);

        $this->rebuildMonthlyTable($file['table']);
        $this->insertRows($file['table'], $mergedRows);

        return [
            'file' => $file['name'],
            'table' => $file['table'],
            'status' => 'imported',
            'message' => 'Imported successfully.',
            'raw_rows' => $header['raw_rows'],
            'merged_rows' => count($mergedRows),
            'skipped_rows' => $header['skipped_rows'],
            'header_row' => $header['row_index'] + 1,
            'mapped_columns' => $header['labels'],
        ];
    }

    private function readRows(string $path, string $extension): array
    {
        if ($extension === 'csv') {
            return $this->readCsvRows($path);
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        $spreadsheet->disconnectWorksheets();

        return $rows;
    }

    private function readCsvRows(string $path): array
    {
        $rows = [];
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('Unable to open CSV file.');
        }

        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    private function detectHeader(array $rows): array
    {
        $best = [
            'row_index' => null,
            'columns' => [],
            'labels' => [],
            'score' => 0,
        ];

        foreach (array_slice($rows, 0, 30, true) as $rowIndex => $row) {
            $candidate = $this->mapHeaderColumns($row);
            $score = $candidate['score'];

            if ($score > $best['score']) {
                $best = [
                    'row_index' => $rowIndex,
                    'columns' => $candidate['columns'],
                    'labels' => $candidate['labels'],
                    'score' => $score,
                ];
            }
        }

        if ($best['row_index'] === null || $best['columns']['po'] === null) {
            throw new RuntimeException('Unable to find a PO column in the first 30 rows.');
        }

        if ($best['columns']['qty'] === null && $best['columns']['total'] === null) {
            throw new RuntimeException('Unable to find quantity or total columns near the PO column.');
        }

        $best['raw_rows'] = max(count($rows) - $best['row_index'] - 1, 0);
        $best['skipped_rows'] = 0;

        return $best;
    }

    private function mapHeaderColumns(array $row): array
    {
        $columns = [
            'po' => null,
            'qty' => null,
            'unit_cost' => null,
            'total' => null,
        ];
        $labels = [];
        $priorities = [];

        foreach ($row as $index => $value) {
            $match = $this->matchHeader($value);

            if (!$match) {
                continue;
            }

            $field = $match['field'];
            $priority = $match['priority'];

            if (!array_key_exists($field, $priorities) || $priority > $priorities[$field]) {
                $columns[$field] = $index;
                $labels[$field] = trim((string) $value);
                $priorities[$field] = $priority;
            }
        }

        $score = 0;
        $score += $columns['po'] !== null ? 10 : 0;
        $score += $columns['qty'] !== null ? 4 : 0;
        $score += $columns['unit_cost'] !== null ? 2 : 0;
        $score += $columns['total'] !== null ? 4 : 0;

        return [
            'columns' => $columns,
            'labels' => $labels,
            'score' => $score,
        ];
    }

    private function matchHeader($value): ?array
    {
        $key = $this->headerKey($value);

        if ($key === '') {
            return null;
        }

        $aliases = [
            'po' => [
                '客户po' => 100,
                'customerpo' => 100,
                'ponumber' => 95,
                'purchaseorder' => 95,
                'purchaseorderno' => 95,
                'ordernumber' => 90,
                'orderno' => 90,
                'po' => 90,
            ],
            'qty' => [
                '数量' => 100,
                'sumofquantity' => 100,
                'quantity' => 95,
                'qty' => 95,
                'qtt' => 90,
                'qnty' => 90,
            ],
            'unit_cost' => [
                'perunitusd' => 120,
                'unitusd' => 115,
                'unitpriceusd' => 115,
                'perunitprice' => 105,
                'perunitrmb' => 100,
                'unitprice' => 95,
                'sumofunitprice' => 95,
                'unitcost' => 95,
                'rate' => 90,
                'price' => 80,
                '单价' => 100,
            ],
            'total' => [
                'totalusd' => 120,
                'amountusd' => 115,
                'totalrmb' => 110,
                'amountrmb' => 105,
                'sumofamount' => 100,
                'unitpricetotal' => 100,
                'pricetotal' => 100,
                'lineamount' => 95,
                'amount' => 90,
                'total' => 90,
                'rmb' => 85,
                '金额' => 100,
            ],
        ];

        foreach ($aliases as $field => $fieldAliases) {
            if (array_key_exists($key, $fieldAliases)) {
                return [
                    'field' => $field,
                    'priority' => $fieldAliases[$key],
                ];
            }
        }

        return null;
    }

    private function headerKey($value): string
    {
        $text = strtolower(trim((string) $value));

        return preg_replace('/[^\p{L}\p{N}]+/u', '', $text) ?: '';
    }

    private function mergeRows(array $rows, array &$header, array $file): array
    {
        $columns = $header['columns'];
        $merged = [];
        $skipped = 0;

        foreach (array_slice($rows, $header['row_index'] + 1, null, true) as $rowIndex => $row) {
            $po = $this->normalizePo($row[$columns['po']] ?? null);

            if ($po === '' || $this->isTotalRow($po)) {
                $skipped++;
                continue;
            }

            $qty = $columns['qty'] !== null ? $this->toNumber($row[$columns['qty']] ?? null) : null;
            $unitCost = $columns['unit_cost'] !== null ? $this->toNumber($row[$columns['unit_cost']] ?? null) : null;
            $total = $columns['total'] !== null ? $this->toNumber($row[$columns['total']] ?? null) : null;

            if ($total === null && $qty !== null && $unitCost !== null) {
                $total = $qty * $unitCost;
            }

            $isAdditionalCharge = $this->isAdditionalChargeRow($row, $qty, $unitCost, $total);

            if ($qty === null && $total === null && $unitCost === null) {
                $skipped++;
                continue;
            }

            if (!array_key_exists($po, $merged)) {
                $merged[$po] = [
                    'po' => $po,
                    'qty' => 0.0,
                    'total' => 0.0,
                    'merged_rows' => 0,
                    'raw_rows' => [],
                ];
            }

            $merged[$po]['qty'] += $isAdditionalCharge ? 0.0 : (float) ($qty ?? 0);
            $merged[$po]['total'] += (float) ($total ?? 0);
            $merged[$po]['merged_rows']++;
            $merged[$po]['raw_rows'][] = $this->rawLogRow(
                $row,
                $rowIndex + 1,
                $po,
                $qty,
                $unitCost,
                $total,
                $isAdditionalCharge
            );
        }

        $header['skipped_rows'] = $skipped;
        $now = now();

        return collect($merged)
            ->map(function ($row) use ($file, $now) {
                $qty = (float) $row['qty'];
                $total = (float) $row['total'];
                $unitCost = $qty != 0.0 ? $total / $qty : 0.0;

                return [
                    'po' => $row['po'],
                    'qty' => round($qty, 4),
                    'unit_cost' => round($unitCost, 6),
                    'unit_price_total' => round($total, 4),
                    'total' => round($total, 4),
                    'year' => $file['year'],
                    'month' => $file['month'],
                    'source_file' => $file['name'],
                    'merged_rows' => $row['merged_rows'],
                    'raw_rows' => json_encode($row['raw_rows'], JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->sortBy('po')
            ->values()
            ->all();
    }

    private function normalizePo($value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_float($value) && floor($value) == $value) {
            return (string) (int) $value;
        }

        $text = trim((string) $value);
        $text = preg_replace('/\.0$/', '', $text);

        return $text ?: '';
    }

    private function toNumber($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $text = trim((string) $value);

        if ($text === '') {
            return null;
        }

        $negative = false;

        if (preg_match('/^\((.*)\)$/', $text, $matches)) {
            $negative = true;
            $text = $matches[1];
        }

        $text = str_ireplace(['usd', 'rmb'], '', $text);
        $text = str_replace([',', '$', '¥', '￥'], '', $text);
        $text = preg_replace('/[^0-9.\-]/', '', $text);

        if ($text === '' || $text === '-' || !is_numeric($text)) {
            return null;
        }

        $number = (float) $text;

        return $negative ? -1 * $number : $number;
    }

    private function isAdditionalChargeRow(array $row, ?float $qty, ?float $unitCost, ?float $total): bool
    {
        $text = strtolower(implode(' ', array_map(function ($value) {
            return trim((string) $value);
        }, $row)));

        if (
            $this->isAdjustmentRow($row)
            || strpos($text, 'additional charge') !== false
            || strpos($text, 'additional fee') !== false
            || strpos($text, 'plate') !== false
            || strpos($text, 'setup') !== false
        ) {
            return true;
        }

        if (
            $qty !== null
            && abs($qty) == 1.0
            && $unitCost !== null
            && $total !== null
            && abs($total - $unitCost) < 0.0001
        ) {
            return true;
        }

        if ($qty !== null && abs($qty) == 1.0 && $total !== null && abs($total) > 5.0) {
            return true;
        }

        return false;
    }

    private function rawLogRow(array $row, int $rowNumber, string $po, ?float $qty, ?float $unitCost, ?float $total, bool $isAdditionalCharge): array
    {
        return [
            'row_number' => $rowNumber,
            'po' => $po,
            'qty' => $qty !== null ? round($qty, 4) : null,
            'unit_cost' => $unitCost !== null ? round($unitCost, 6) : null,
            'unit_price_total' => $total !== null ? round($total, 4) : null,
            'total' => $total !== null ? round($total, 4) : null,
            'counts_in_qty' => !$isAdditionalCharge,
            'type' => $isAdditionalCharge ? 'Additional charge' : 'Product qty',
            'source_text' => $this->sourceText($row),
        ];
    }

    private function sourceText(array $row): string
    {
        $values = array_values(array_filter(array_map(function ($value) {
            return trim((string) $value);
        }, $row), function ($value) {
            return $value !== '';
        }));

        return implode(' | ', array_slice($values, 0, 12));
    }

    private function isAdjustmentRow(array $row): bool
    {
        $text = strtolower(implode(' ', array_map(function ($value) {
            return trim((string) $value);
        }, $row)));

        return strpos($text, '其他费') !== false
            || strpos($text, 'rounding') !== false
            || strpos($text, 'adjustment') !== false
            || strpos($text, '取整') !== false;
    }

    private function isTotalRow(string $po): bool
    {
        $key = $this->headerKey($po);

        return in_array($key, ['total', 'grandtotal', 'subtotal', '合计', '总计'], true);
    }

    private function rebuildMonthlyTable(string $table): void
    {
        if (!$this->isDuluxTableName($table)) {
            throw new RuntimeException('Invalid DULUX table name.');
        }

        Schema::dropIfExists($table);
        Schema::create($table, function (Blueprint $schema) {
            $schema->bigIncrements('id');
            $schema->string('po', 100)->nullable()->index();
            $schema->decimal('qty', 15, 4)->default(0);
            $schema->decimal('unit_cost', 15, 6)->default(0);
            $schema->decimal('unit_price_total', 15, 4)->default(0);
            $schema->decimal('total', 15, 4)->default(0);
            $schema->unsignedSmallInteger('year')->index();
            $schema->unsignedTinyInteger('month')->index();
            $schema->string('source_file', 120);
            $schema->unsignedInteger('merged_rows')->default(1);
            $schema->json('raw_rows')->nullable();
            $schema->timestamps();
        });
    }

    private function ensureSplitTable(): void
    {
        if (Schema::hasTable(self::SPLIT_TABLE)) {
            return;
        }

        Schema::create(self::SPLIT_TABLE, function (Blueprint $schema) {
            $schema->bigIncrements('id');
            $schema->string('table_name', 64);
            $schema->string('original_po', 100);
            $schema->unsignedBigInteger('original_row_id')->nullable();
            $schema->string('source_file', 120)->nullable();
            $schema->longText('splits')->nullable();
            $schema->timestamps();
            $schema->unique(['table_name', 'original_po']);
        });
    }

    private function ensureRunningMeterUpdateTable(): void
    {
        if (Schema::hasTable(self::RUNNING_METER_TABLE)) {
            return;
        }

        Schema::create(self::RUNNING_METER_TABLE, function (Blueprint $schema) {
            $schema->bigIncrements('id');
            $schema->string('table_name', 64);
            $schema->string('original_po', 100);
            $schema->unsignedBigInteger('original_row_id')->nullable();
            $schema->string('source_file', 120)->nullable();
            $schema->decimal('qty', 15, 4)->default(0);
            $schema->decimal('unit_cost', 15, 6)->default(0);
            $schema->decimal('unit_price_total', 15, 4)->default(0);
            $schema->decimal('additional', 15, 4)->default(0);
            $schema->decimal('total', 15, 4)->default(0);
            $schema->timestamps();
            $schema->unique(['table_name', 'original_po']);
        });
    }

    private function ensureVerificationTable(): void
    {
        if (Schema::hasTable(self::VERIFICATION_TABLE)) {
            return;
        }

        Schema::create(self::VERIFICATION_TABLE, function (Blueprint $schema) {
            $schema->bigIncrements('id');
            $schema->string('table_name', 64);
            $schema->unsignedBigInteger('original_row_id');
            $schema->string('po', 100);
            $schema->unsignedTinyInteger('verified')->default(0);
            $schema->timestamps();
            $schema->unique(['table_name', 'original_row_id', 'po'], 'dulux_row_verifications_unique');
        });
    }

    private function rebuildCombineTable(): void
    {
        Schema::dropIfExists(self::COMBINE_TABLE);
        Schema::create(self::COMBINE_TABLE, function (Blueprint $schema) {
            $schema->bigIncrements('id');
            $schema->string('po', 100)->unique();
            $schema->decimal('qty', 15, 4)->default(0);
            $schema->decimal('unit_cost_before', 15, 6)->default(0);
            $schema->decimal('total_total_before', 15, 4)->default(0);
            $schema->decimal('additinal', 15, 4)->default(0);
            $schema->decimal('unit_cost_after', 15, 6)->default(0);
            $schema->decimal('total_after', 15, 4)->default(0);
            $schema->decimal('usd_unit_cost', 15, 6)->default(0);
            $schema->decimal('usd_total', 15, 4)->default(0);
            $schema->text('comments')->nullable();
            $schema->timestamps();
        });
    }

    private function insertRows(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function isDuluxTableName(?string $table): bool
    {
        return is_string($table) && preg_match('/^dulux_\d{4}_\d{2}$/', $table) === 1;
    }

    public function makePricingDataForOrders(Request $request)
    {
        if (!Schema::hasTable(self::COMBINE_TABLE)) {
            return redirect()
                ->route('admin.dulux-order-pricing.index')
                ->with('dulux_import_error', 'DULUX combines table not found. Run Update DULUX Combines first.');
        }

        $ignoreProductIds = rollProductIds();
        $ignoreFinishes = notPriceDependentFinishesForMylar();
        $finishNames = FinishingOption::where('file_type', 1)
            ->whereNotIn('id', $ignoreFinishes)
            ->pluck('name', 'id')
            ->toArray();

        $productFilterId = $request->filled('product_id') || $request->filled('subcategory')
            ? (int) ($request->input('product_id') ?: $request->input('subcategory'))
            : null;
        if ($productFilterId <= 0) {
            $productFilterId = null;
        }

        $query = DB::table(self::COMBINE_TABLE . ' as dc')
            ->join('us_customer_order as uco', 'uco.ref_order_id', '=', 'dc.po')
            ->join('invoice_details as invd', 'invd.id', '=', 'uco.invoice_detail_id')
            ->leftJoin('us_customer_order_img as img', 'img.id', '=', 'uco.image')
            ->where('additinal', '=', 0)
            ->where('usd_unit_cost', '!=', 0)
            ->orderBy('dc.po')
            ->select([
                'dc.po as order_no',
                'dc.qty as quantity',
                'dc.usd_unit_cost as unit_price',
                'invd.json',
                'uco.dimension as order_dimension',
                'uco.thickness_micro as order_micron',
                'img.id as joined_product_id',
                'img.img_name as joined_product_name',
                'img.dimension_name as joined_dimension_name',
                'img.type as joined_product_type',
            ]);

        if ($productFilterId !== null) {
            $query->where('uco.image', $productFilterId);
        }

        $rows = $query->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="dulux_pricing_data_' . now()->format('Y-m-d_H-i-s') . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($rows, $ignoreProductIds, $finishNames) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'order_no',
                'product',
                'material',
                'dimensions',
                'width',
                'height',
                'gusset',
                'area',
                'micron',
                'Quantity',
                'skus',
                'unit_price',
                'finishes',
            ]);

            foreach ($rows as $row) {
                $json = json_decode($row->json);
                if (empty($json)) {
                    continue;
                }

                $finishes = $this->pricedFinishesFromInvoiceJson($json, $finishNames);
                if ($finishes === '') {
                    continue;
                }

                $material = $json->material->product_name ?? null;
                if (empty($material)) {
                    continue;
                }

                $product = $json->us_orderdel_img ?? null;
                $productId = is_object($product) ? (int) ($product->id ?? 0) : (int) ($row->joined_product_id ?? 0);
                $productType = is_object($product) ? (int) ($product->type ?? 0) : (int) ($row->joined_product_type ?? 0);
                if (
                    $productId === 0
                    || $productType !== 1
                    || in_array($productId, $ignoreProductIds, true)
                ) {
                    continue;
                }

                $dimensionValues = $json->dimension ?? $row->order_dimension ?? [];
                $dimensionNames = is_object($product)
                    ? ($product->dimension_name ?? $row->joined_dimension_name ?? [])
                    : ($row->joined_dimension_name ?? []);
                $named = $this->namedDimensionsFromValues($dimensionValues, $dimensionNames);
                $dimensions = $this->formatDimensionsList($dimensionValues);

                fputcsv($handle, [
                    $row->order_no,
                    (is_object($product) ? ($product->img_name ?? null) : null) ?: ($row->joined_product_name ?? ''),
                    $material,
                    $dimensions,
                    $named['width'],
                    $named['height'],
                    $named['gusset'],
                    $json->area ?? null,
                    $json->thickness_micro ?? $row->order_micron ?? null,
                    $row->quantity,
                    $json->no_of_qty ?? null,
                    $row->unit_price,
                    $finishes,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Format dimension values as "2 x 4 x 3".
     *
     * @param  mixed  $dimension
     */
    private function formatDimensionsList($dimension): ?string
    {
        $values = is_array($dimension) ? $dimension : json_decode((string) $dimension, true);
        if (!is_array($values)) {
            $text = trim((string) $dimension);

            return $text !== '' ? $text : null;
        }

        $parts = [];
        foreach ($values as $value) {
            $part = trim((string) $value);
            if ($part !== '') {
                $parts[] = $part;
            }
        }

        return $parts === [] ? null : implode(' x ', $parts);
    }

    public function downloadPricingFile(Request $request)
    {
        $isCombined = $request->boolean('combine');

        $validated = $request->validate([
            'combine' => ['nullable'],
            'file_type_id' => [$isCombined ? 'nullable' : 'required', 'integer', 'exists:file_types,id'],
            'file_type_ids' => [$isCombined ? 'required' : 'nullable', 'array', 'min:1'],
            'file_type_ids.*' => ['integer', 'exists:file_types,id'],
            'duration' => ['required', 'in:last_30_days,last_90_days,last_6_months,last_12_months,current_year,all_time,custom'],
            'from_date' => ['nullable', 'required_if:duration,custom', 'date'],
            'to_date' => ['nullable', 'required_if:duration,custom', 'date', 'after_or_equal:from_date'],
        ]);

        [$fromDate, $toDate] = $this->pricingExportDateRange(
            $validated['duration'],
            $validated['from_date'] ?? null,
            $validated['to_date'] ?? null
        );

        if ($isCombined) {
            $fileTypeIds = array_values(array_unique(array_map('intval', $validated['file_type_ids'] ?? [])));
            $fileTypes = FileType::query()
                ->select('id', 'name', 'alt_name', 'type')
                ->whereIn('id', $fileTypeIds)
                ->orderBy('id')
                ->get();

            if ($fileTypes->isEmpty()) {
                abort(422, 'Select at least one valid file type.');
            }

            return $this->streamPricingFileExport($fileTypes, $fromDate, $toDate, true);
        }

        $fileType = FileType::query()
            ->select('id', 'name', 'alt_name', 'type')
            ->findOrFail((int) $validated['file_type_id']);

        return $this->streamPricingFileExport(collect([$fileType]), $fromDate, $toDate, false);
    }

    /**
     * Stream one or more file-type pricing CSVs. Combined mode prefixes each row
     * with file_type metadata. Dimensions are always exported as canonical
     * length/width/height/gusset/diameter (+ has_* flags) for Sale AI.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\FileType>  $fileTypes
     */
    private function streamPricingFileExport(Collection $fileTypes, $fromDate, $toDate, bool $combined)
    {
        $includeMicron = false;
        foreach ($fileTypes as $fileType) {
            if ((int) $fileType->id === 1) {
                $includeMicron = true;
                break;
            }
        }

        $canonicalDims = PricingExportDimensionNormalizer::CANONICAL;
        $presenceFlags = array_map(function ($dim) {
            return 'has_' . $dim;
        }, $canonicalDims);

        $csvHeaders = array_merge(
            $combined ? ['file_type_id', 'file_type', 'category'] : [],
            [
                'customer_id',
                'order_no',
                'product_name',
                'material_name',
                'shipment_service',
                'turnaround_days',
                'area',
                'pantone_colors',
                'skus',
            ],
            $canonicalDims,
            $presenceFlags,
            [
                'dimension_name',
                'dimension',
            ],
            $includeMicron ? ['micron'] : [],
            [
                'quantity',
                'is_invoiced',
                'calculated_unit_cost',
                'unit_price',
                'finishes',
            ]
        );

        $detailTypes = $fileTypes
            ->map(fn($fileType) => (int) ($fileType->type ?: $fileType->id))
            ->unique()
            ->values()
            ->all();
        $fileTypeByDetailType = [];
        foreach ($fileTypes as $fileType) {
            $fileTypeByDetailType[(int) ($fileType->type ?: $fileType->id)] = $fileType;
        }

        $ignoreTrstReps = [10,16];
        $ignoreTestCustomers = [519,523,1283];

        $query = UsCustomerOrderLastest::query()
            ->select('id', 'customer_id', 'ref_order_id', 'created_at', 'status_order')
            ->with([
                'order_Detail:id,us_customer_order_id,dimension,area,thickness_micro,color,image,type,no_of_qty,board_id,ups_service,time,sku_qty1,sku_qty2,sku_qty3,unit_cost1,unit_cost2,unit_cost3,selected_tier,actual_cost1,actual_cost2,actual_cost3',
                'order_Detail.material:id,product_name',
                'order_Detail.usOrderdelImg:id,img_name,dimension_name',
                'order_Detail.all_finishing:query_detail_id,finishing_id,value',
                'order_Detail.all_finishing.finish_name:id,name',
                'order_Detail.shipmentService:id,service',
                'activeInvoice:id,po_num',
                'activeInvoice.estimate_detail:id,invoice_id,query_detail_id,unit_quantity',
            ])
            ->whereHas('order_Detail', function ($detailQuery) use ($detailTypes) {
                $detailQuery->whereIn('type', $detailTypes);
            })
            ->whereIn('status_order', [4, 5])
            ->whereNotIn('customer_id', $ignoreTestCustomers)
            ->whereNotIn('sale_representative_id', $ignoreTrstReps);

        if ($fromDate && $toDate) {
            $query->whereBetween('created_at', [$fromDate, $toDate]);
        }

        $dateSuffix = $fromDate && $toDate
            ? $fromDate->format('Ymd') . '_to_' . $toDate->format('Ymd')
            : 'all_time';

        if ($combined) {
            $typeSlug = $fileTypes->count() === 1
                ? (Str::slug($fileTypes->first()->alt_name ?: $fileTypes->first()->name, '_') ?: 'file_type_' . $fileTypes->first()->id)
                : ('combined_' . $fileTypes->count() . '_types');
            $fileName = 'quotes_export_' . $typeSlug . '_' . $dateSuffix . '_' . now()->format('His') . '.csv';
        } else {
            $fileType = $fileTypes->first();
            $fileTypeName = Str::slug($fileType->alt_name ?: $fileType->name, '_') ?: 'file_type_' . $fileType->id;
            $fileName = 'quotes_export_' . $fileTypeName . '_' . $dateSuffix . '_' . now()->format('His') . '.csv';
        }

        $normalizer = new PricingExportDimensionNormalizer();

        return response()->streamDownload(function () use (
            $query,
            $csvHeaders,
            $includeMicron,
            $combined,
            $detailTypes,
            $fileTypeByDetailType,
            $normalizer,
            $fileName
        ) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $csvHeaders);

            $validation = $normalizer->emptyStats();

            $query->chunkById(200, function ($orders) use (
                $handle,
                $csvHeaders,
                $includeMicron,
                $combined,
                $detailTypes,
                $fileTypeByDetailType,
                $normalizer,
                &$validation
            ) {
                foreach ($orders as $order) {
                    $approvedInvoice = $order->activeInvoice;
                    $invoiceDetails = $approvedInvoice ? $approvedInvoice->estimate_detail->keyBy('query_detail_id') : collect();

                    foreach ($order->order_Detail as $detail) {
                        $detailType = (int) $detail->type;
                        if (!in_array($detailType, $detailTypes, true)) {
                            continue;
                        }

                        $fileType = $fileTypeByDetailType[$detailType] ?? null;
                        if (!$fileType) {
                            continue;
                        }

                        $invoiceDetail = $invoiceDetails->get($detail->id);
                        $finishes = $detail->all_finishing
                            ->map(function ($finish) {
                                $name = optional($finish->finish_name)->name;
                                return $name ? $name . ($finish->value ? ' ' . $finish->value : '') : null;
                            })
                            ->filter()
                            ->implode(', ');

                        $normalized = $normalizer->normalize(
                            optional($detail->usOrderdelImg)->dimension_name,
                            $detail->dimension
                        );

                        $selectedTiers = json_decode((string) $detail->selected_tier, true);
                        $selectedTiers = is_array($selectedTiers) ? $selectedTiers : [1, 2, 3];
                        $selectedTiers = array_values(array_unique(array_filter(array_map('intval', $selectedTiers), function ($tier) {
                            return $tier >= 1 && $tier <= 3;
                        })));

                        foreach ($selectedTiers as $tier) {
                            $quantityColumn = 'sku_qty' . $tier;
                            $unitPriceColumn = 'unit_cost' . $tier;
                            $calculatedCostColumn = 'actual_cost' . $tier;
                            $quantities = json_decode((string) $detail->{$quantityColumn}, true);
                            $quantity = array_sum(is_array($quantities) ? $quantities : []);
                            $unitPrice = $detail->{$unitPriceColumn};

                            if ((float) $unitPrice == 0.0 || (float) $quantity == 0.0) {
                                continue;
                            }

                            $normalizer->accumulateStats($validation, $normalized);

                            $fileTypeLabel = $fileType->name ?: ($fileType->alt_name ?: ('Type ' . $fileType->id));
                            $row = array_merge(
                                $combined ? [
                                    'file_type_id' => $fileType->id,
                                    'file_type' => $fileType->alt_name ?: $fileType->name,
                                    'category' => $fileTypeLabel,
                                ] : [],
                                [
                                    'customer_id' => $order->customer_id,
                                    'order_no' => $order->ref_order_id,
                                    'product_name' => optional($detail->usOrderdelImg)->img_name ?? '',
                                    'material_name' => optional($detail->material)->product_name ?? '',
                                    'shipment_service' => optional($detail->shipmentService)->service ?? '',
                                    'turnaround_days' => $detail->time ?? '',
                                    'area' => $detail->area,
                                    'pantone_colors' => $detail->color,
                                    'skus' => $detail->no_of_qty,
                                    'length' => $normalized['length'],
                                    'width' => $normalized['width'],
                                    'height' => $normalized['height'],
                                    'gusset' => $normalized['gusset'],
                                    'diameter' => $normalized['diameter'],
                                    'has_length' => $normalized['has_length'],
                                    'has_width' => $normalized['has_width'],
                                    'has_height' => $normalized['has_height'],
                                    'has_gusset' => $normalized['has_gusset'],
                                    'has_diameter' => $normalized['has_diameter'],
                                    'dimension_name' => $normalized['dimension_name'],
                                    'dimension' => $normalized['dimension'],
                                    'quantity' => $quantity,
                                    'is_invoiced' => $invoiceDetail && (float) $invoiceDetail->unit_quantity === (float) $quantity ? 1 : 0,
                                    'calculated_unit_cost' => $detail->{$calculatedCostColumn},
                                    'unit_price' => $unitPrice,
                                    'finishes' => $finishes,
                                ]
                            );

                            if ($includeMicron) {
                                $row['micron'] = ((int) $fileType->id === 1) ? ($detail->thickness_micro ?? '') : '';
                            }

                            fputcsv($handle, array_map(function ($header) use ($row) {
                                return $row[$header] ?? '';
                            }, $csvHeaders));
                        }
                    }
                }
            }, 'id', 'id');

            fclose($handle);

            Log::info('Sale AI pricing CSV export validation', [
                'file' => $fileName,
                'combined' => $combined,
                'total_exported_rows' => $validation['total_rows'],
                'rows_with_dimensions' => $validation['rows_with_dimensions'],
                'rows_without_dimensions' => $validation['rows_without_dimensions'],
                'valid_dimension_counts' => $validation['valid_counts'],
                'missing_dimension_counts' => $validation['missing_counts'],
                'unknown_dimension_names' => $validation['unknown_name_counts'],
                'mismatched_name_value_arrays' => $validation['mismatch_count'],
                'invalid_numeric_values' => $validation['invalid_numeric_count'],
                'duplicate_canonical_mappings' => $validation['duplicate_canonical_count'],
            ]);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function pricingExportDateRange(string $duration, ?string $fromDate, ?string $toDate): array
    {
        $end = Carbon::now()->endOfDay();

        switch ($duration) {
            case 'last_30_days':
                return [$end->copy()->subDays(29)->startOfDay(), $end];
            case 'last_90_days':
                return [$end->copy()->subDays(89)->startOfDay(), $end];
            case 'last_6_months':
                return [$end->copy()->subMonths(6)->startOfDay(), $end];
            case 'last_12_months':
                return [$end->copy()->subMonths(12)->startOfDay(), $end];
            case 'current_year':
                return [$end->copy()->startOfYear(), $end];
            case 'custom':
                return [Carbon::parse($fromDate)->startOfDay(), Carbon::parse($toDate)->endOfDay()];
            case 'all_time':
            default:
                return [null, null];
        }
    }

    private function pricedFinishesFromInvoiceJson($json, array $finishNames): string
    {
        $allFinishing = $json->all_finishing ?? [];
        if (is_object($allFinishing)) {
            $allFinishing = (array) $allFinishing;
        }

        $finishes = [];
        if (is_array($allFinishing)) {
            foreach ($allFinishing as $finish) {
                $finishId = is_object($finish) ? ($finish->finishing_id ?? null) : ($finish['finishing_id'] ?? null);
                if ($finishId !== null && isset($finishNames[$finishId])) {
                    $finishes[] = $finishNames[$finishId];
                }
            }
        }

        if ($finishes !== []) {
            return implode(', ', array_values(array_unique($finishes)));
        }

        $fallback = [];
        foreach (['first', 'glass', 'bossing', 'cut', 'pasting', 'extra_finishes'] as $key) {
            $value = $json->$key ?? null;
            if (!$value || $value === 'null') {
                continue;
            }

            $decoded = is_string($value) ? json_decode($value, true) : $value;
            if (is_array($decoded)) {
                $fallback = array_merge($fallback, $decoded);
            }
        }

        if (!empty($json->zipper) && $json->zipper !== 'null') {
            $fallback[] = $json->zipper;
        }

        $pricedNames = array_values($finishNames);
        $fallback = array_values(array_filter($fallback, function ($finish) use ($pricedNames) {
            return $finish !== null && $finish !== '' && $finish !== 'null' && in_array($finish, $pricedNames, true);
        }));

        return $fallback === [] ? '' : implode(', ', $fallback);
    }

    private function addOptionalSelect($query, string $table, string $column, string $alias, string $prefix = 'uco'): void
    {
        if (Schema::hasColumn($table, $column)) {
            $query->addSelect($prefix . '.' . $column . ' as ' . $alias);
            return;
        }

        $query->addSelect(DB::raw('NULL as ' . $alias));
    }

    private function skuCountFromRow($row)
    {
        if ($row->detail_skus !== null && $row->detail_skus !== '') {
            return $row->detail_skus;
        }

        if ($row->order_skus !== null && $row->order_skus !== '') {
            return $row->order_skus;
        }

        $skuNames = json_decode((string) $row->sku_name, true);

        return is_array($skuNames) ? count($skuNames) : null;
    }

    private function namedDimensionsFromValues($dimension, $dimensionName): array
    {
        $values = is_array($dimension) ? $dimension : json_decode((string) $dimension, true);
        $names = is_array($dimensionName) ? $dimensionName : json_decode((string) $dimensionName, true);
        if (is_object($dimensionName)) {
            $names = (array) $dimensionName;
        }
        $parts = [
            'width' => null,
            'height' => null,
            'gusset' => null,
        ];

        if (!is_array($values)) {
            return $parts;
        }

        $names = is_array($names) ? $names : [];
        $findIndex = function (array $keywords) use ($names) {
            foreach ($names as $index => $name) {
                if (in_array(strtolower(trim((string) $name)), $keywords, true)) {
                    return $index;
                }
            }

            return false;
        };

        $wIndex = $findIndex(['w', 'width']);
        $hIndex = $findIndex(['h', 'height']);
        $gIndex = $findIndex(['g', 'gusset', 'guzzet']);

        $parts['width'] = ($wIndex !== false && isset($values[$wIndex])) ? $values[$wIndex] : null;
        $parts['height'] = ($hIndex !== false && isset($values[$hIndex])) ? $values[$hIndex] : null;
        $parts['gusset'] = ($gIndex !== false && isset($values[$gIndex])) ? $values[$gIndex] : null;

        return $parts;
    }

    private function finishesFromExtra($extraFinishes, array $ignoredFinishNames = []): ?string
    {
        $ignored = array_map(function ($name) {
            return strtolower(trim((string) $name));
        }, $ignoredFinishNames);

        $keep = function ($name) use ($ignored) {
            $name = trim((string) $name);

            return $name !== ''
                && $name !== 'null'
                && !in_array(strtolower($name), $ignored, true);
        };

        $decoded = json_decode((string) $extraFinishes, true);
        if (is_array($decoded)) {
            $names = array_values(array_filter(array_map('strval', $decoded), $keep));
            return $names === [] ? null : implode(', ', $names);
        }

        $text = trim((string) $extraFinishes);

        return $keep($text) ? $text : null;
    }

    /**
     * China ledger page shell (filters load data via AJAX POST).
     */
    public function chinaLedger()
    {
        $products = UsCustomerOrderImg::query()
            ->select('id', 'img_name')
            ->where('type', 1)
            ->where('status', 1)
            ->orderBy('img_name')
            ->get();
        $monthOptions = $this->chinaLedgerMonthOptions();

        return view('vendor.voyager.dulux-order-pricing.china-ledger', compact(
            'products',
            'monthOptions'
        ));
    }

    /**
     * AJAX: filtered China ledger rows + summary.
     */
    public function chinaLedgerData(Request $request, ChinaAiMylarPricingService $chinaAi)
    {
        $payload = $this->buildChinaLedgerPayload($request, $chinaAi);
        if ($payload['error'] !== null) {
            return response()->json([
                'status' => 'error',
                'message' => $payload['error'],
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'months' => $payload['months'],
            'product_id' => $payload['product_id'],
            'summary' => $payload['summary'],
            'rows' => $payload['rows'],
        ]);
    }

    /**
     * AJAX POST: professionally styled Excel workbook for the filtered China ledger.
     */
    public function chinaLedgerExcel(Request $request, ChinaAiMylarPricingService $chinaAi): StreamedResponse|\Illuminate\Http\JsonResponse
    {
        $payload = $this->buildChinaLedgerPayload($request, $chinaAi);
        if ($payload['error'] !== null) {
            return response()->json([
                'status' => 'error',
                'message' => $payload['error'],
            ], 422);
        }

        $spreadsheet = $this->buildChinaLedgerSpreadsheet(
            collect($payload['rows']),
            $payload['summary'],
            $payload['months'],
            $payload['product_label']
        );
        $writer = new Xlsx($spreadsheet);
        $filename = 'china_ledger_' . now()->format('Y_m_d_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer, $spreadsheet) {
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * AJAX POST: find DULUX combine order-spec matches for a quote project detail.
     */
    public function chinaLedgerMatchSpecs(Request $request)
    {
        abort_unless(checkUserRoles('developer'), 403);

        $validated = $request->validate([
            'detail_id' => ['required', 'integer', 'exists:us_customer_order_latest_details,id'],
            'match_product' => ['nullable'],
            'match_material' => ['nullable'],
            'match_sizes' => ['nullable'],
            'match_finishes' => ['nullable'],
            'match_qty' => ['nullable'],
            'match_qty_tier1' => ['nullable'],
            'match_qty_tier2' => ['nullable'],
            'match_qty_tier3' => ['nullable'],
        ]);

        $matchProduct = $request->boolean('match_product', true);
        $matchMaterial = $request->boolean('match_material', true);
        $matchSizes = $request->boolean('match_sizes', true);
        $matchFinishes = $request->boolean('match_finishes', true);
        $matchQty = $request->boolean('match_qty', true);
        $matchQtyTiers = [
            1 => $request->boolean('match_qty_tier1', false),
            2 => $request->boolean('match_qty_tier2', false),
            3 => $request->boolean('match_qty_tier3', false),
        ];
        // Qty checked but no tier selected → default Tier 1
        if ($matchQty && !in_array(true, $matchQtyTiers, true)) {
            $matchQtyTiers[1] = true;
        }

        if (!$matchProduct && !$matchMaterial && !$matchSizes && !$matchFinishes && !$matchQty) {
            return response()->json([
                'status' => 'error',
                'message' => 'Select at least one match parameter.',
            ], 422);
        }

        if (!Schema::hasTable(self::COMBINE_TABLE)) {
            return response()->json([
                'status' => 'error',
                'message' => 'DULUX combines table not found. Run Update DULUX Combines first.',
            ], 422);
        }

        $detail = UsCustomerOrderLatestDetails::with([
            'material:id,product_name',
            'usOrderdelImg:id,img_name,dimension_name,type',
            'all_finishing.finish_name:id,name',
        ])->findOrFail((int) $validated['detail_id']);

        $target = $this->buildChinaLedgerMatchTargetFromDetail($detail);
        $ignoreProductIds = rollProductIds();
        $ignoreFinishes = notPriceDependentFinishesForMylar();
        $finishNames = FinishingOption::where('file_type', 1)
            ->whereNotIn('id', $ignoreFinishes)
            ->pluck('name', 'id')
            ->toArray();

        $query = DB::table(self::COMBINE_TABLE . ' as dc')
            ->join('us_customer_order as uco', 'uco.ref_order_id', '=', 'dc.po')
            ->join('invoice_details as invd', 'invd.id', '=', 'uco.invoice_detail_id')
            ->leftJoin('us_customer_order_img as img', 'img.id', '=', 'uco.image')
            ->where('dc.additinal', '=', 0)
            ->where('dc.usd_unit_cost', '!=', 0)
            ->orderBy('dc.po')
            ->select([
                'dc.po as order_no',
                'dc.qty as quantity',
                'dc.usd_unit_cost as unit_price',
                'invd.json',
                'uco.dimension as order_dimension',
                'uco.thickness_micro as order_micron',
                'img.id as joined_product_id',
                'img.img_name as joined_product_name',
                'img.dimension_name as joined_dimension_name',
                'img.type as joined_product_type',
            ]);

        if ($matchProduct && !empty($target['product_id'])) {
            $query->where('uco.image', (int) $target['product_id']);
        }

        $qtyRanges = [];
        if ($matchQty) {
            foreach ($matchQtyTiers as $tier => $enabled) {
                if (!$enabled) {
                    continue;
                }
                $tierQty = (float) ($target['tier_qtys'][$tier] ?? 0);
                if ($tierQty <= 0) {
                    continue;
                }
                $qtyRanges[] = [
                    'tier' => (int) $tier,
                    'qty' => round($tierQty, 4),
                    'min' => round($tierQty * 0.98, 4),
                    'max' => round($tierQty * 1.02, 4),
                ];
            }

            if ($qtyRanges !== []) {
                $query->where(function ($q) use ($qtyRanges) {
                    foreach ($qtyRanges as $range) {
                        $q->orWhereBetween('dc.qty', [$range['min'], $range['max']]);
                    }
                });
            } else {
                // Qty filter on but no usable tier qty → force empty result set
                $query->whereRaw('1 = 0');
            }
        }

        $rawRows = $query->limit(1500)->get();
        $matches = [];

        foreach ($rawRows as $row) {
            $json = json_decode($row->json);
            if (empty($json)) {
                continue;
            }

            $finishes = $this->pricedFinishesFromInvoiceJson($json, $finishNames);
            if ($finishes === '') {
                continue;
            }

            $material = trim((string) ($json->material->product_name ?? ''));
            if ($material === '') {
                continue;
            }

            $product = $json->us_orderdel_img ?? null;
            $productId = is_object($product) ? (int) ($product->id ?? 0) : (int) ($row->joined_product_id ?? 0);
            $productType = is_object($product) ? (int) ($product->type ?? 0) : (int) ($row->joined_product_type ?? 0);
            $productName = (is_object($product) ? ($product->img_name ?? null) : null) ?: ($row->joined_product_name ?? '');

            if (
                $productId === 0
                || $productType !== 1
                || in_array($productId, $ignoreProductIds, true)
            ) {
                continue;
            }

            $dimensionValues = $json->dimension ?? $row->order_dimension ?? [];
            $dimensions = $this->formatDimensionsList($dimensionValues);
            $qty = round((float) $row->quantity, 4);

            if ($matchProduct && !empty($target['product_id']) && (int) $target['product_id'] !== $productId) {
                continue;
            }

            if ($matchMaterial) {
                if ($target['material'] === '' || strcasecmp($target['material'], $material) !== 0) {
                    continue;
                }
            }

            if ($matchSizes) {
                $targetParts = $target['dimension_parts'];
                if ($targetParts === [] || !$this->rowMatchesExactDimensions((string) ($dimensions ?? ''), $targetParts)) {
                    continue;
                }
            }

            if ($matchFinishes) {
                if (!$this->finishNamesMatch($target['finish_names'], $finishes)) {
                    continue;
                }
            }

            if ($matchQty) {
                if ($qtyRanges === [] || !$this->qtyMatchesAnyRange($qtyRanges, $qty)) {
                    continue;
                }
            }

            $matches[] = [
                'order_no' => $row->order_no,
                'product' => $productName,
                'material' => $material,
                'dimensions' => $dimensions,
                'quantity' => $qty,
                'unit_price' => round((float) $row->unit_price, 6),
                'finishes' => $finishes,
                'micron' => $json->thickness_micro ?? $row->order_micron ?? null,
            ];

            if (count($matches) >= 200) {
                break;
            }
        }

        return response()->json([
            'status' => 'ok',
            'target' => [
                'detail_id' => (int) $detail->id,
                'project_name' => $detail->job_name,
                'product' => $target['product_name'],
                'material' => $target['material'],
                'dimensions' => $target['dimensions'],
                'finishes' => implode(', ', $target['finish_names']),
                'qtys' => $target['qtys'],
                'tier_qtys' => $target['tier_qtys'],
                'qty_ranges' => $qtyRanges,
            ],
            'filters' => [
                'match_product' => $matchProduct,
                'match_material' => $matchMaterial,
                'match_sizes' => $matchSizes,
                'match_finishes' => $matchFinishes,
                'match_qty' => $matchQty,
                'match_qty_tier1' => $matchQtyTiers[1],
                'match_qty_tier2' => $matchQtyTiers[2],
                'match_qty_tier3' => $matchQtyTiers[3],
            ],
            'count' => count($matches),
            'rows' => $matches,
        ]);
    }

    /**
     * @return array{
     *     product_id: ?int,
     *     product_name: ?string,
     *     material: string,
     *     dimensions: ?string,
     *     dimension_parts: list<string>,
     *     finish_names: list<string>,
     *     qtys: list<float>,
     *     tier_qtys: array<int, float>
     * }
     */
    private function buildChinaLedgerMatchTargetFromDetail(UsCustomerOrderLatestDetails $detail): array
    {
        $ignoreFinishes = notPriceDependentFinishesForMylar();
        $finishNames = [];
        foreach ($detail->all_finishing as $finishRow) {
            $finishId = (int) ($finishRow->finishing_id ?? 0);
            if ($finishId <= 0 || in_array($finishId, $ignoreFinishes, true)) {
                continue;
            }
            $name = trim((string) (optional($finishRow->finish_name)->name ?? ''));
            if ($name !== '') {
                $finishNames[$name] = $name;
            }
        }

        $tierQtys = [];
        $qtys = [];
        foreach ([1, 2, 3] as $tier) {
            $column = 'sku_qty' . $tier;
            $decoded = json_decode((string) ($detail->{$column} ?? '[]'), true);
            if (!is_array($decoded)) {
                continue;
            }
            $sum = round(array_sum(array_map('floatval', $decoded)), 4);
            if ($sum > 0) {
                $tierQtys[$tier] = $sum;
                $qtys[] = $sum;
            }
        }
        $qtys = array_values(array_unique($qtys));

        $dimensions = $this->formatDimensionsList($detail->dimension);

        return [
            'product_id' => $detail->image ? (int) $detail->image : null,
            'product_name' => optional($detail->usOrderdelImg)->img_name,
            'material' => trim((string) (optional($detail->material)->product_name ?? '')),
            'dimensions' => $dimensions,
            'dimension_parts' => $this->parseDimensionParts((string) ($dimensions ?? '')),
            'finish_names' => array_values($finishNames),
            'qtys' => $qtys,
            'tier_qtys' => $tierQtys,
        ];
    }

    private function finishNamesMatch(array $targetNames, string $candidateCsv): bool
    {
        $normalize = function ($names) {
            $out = [];
            foreach ($names as $name) {
                $name = strtolower(trim((string) $name));
                if ($name !== '') {
                    $out[$name] = $name;
                }
            }
            $values = array_values($out);
            sort($values);

            return $values;
        };

        $target = $normalize($targetNames);
        $candidate = $normalize(preg_split('/\s*,\s*/', $candidateCsv) ?: []);

        if ($target === [] && $candidate === []) {
            return true;
        }

        return $target === $candidate;
    }

    /**
     * @param  list<float>  $qtys
     */
    private function qtyListContains(array $qtys, float $value): bool
    {
        foreach ($qtys as $qty) {
            if (abs((float) $qty - $value) < 0.0001) {
                return true;
            }
        }

        return false;
    }

    /**
     * Qty match within ±2% of any selected tier target.
     *
     * @param  list<array{tier:int,qty:float,min:float,max:float}>  $ranges
     */
    private function qtyMatchesAnyRange(array $ranges, float $value): bool
    {
        foreach ($ranges as $range) {
            $min = (float) ($range['min'] ?? 0);
            $max = (float) ($range['max'] ?? 0);
            if ($value + 0.0001 >= $min && $value - 0.0001 <= $max) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{
     *     error: ?string,
     *     months: string[],
     *     product_id: ?int,
     *     product_label: string,
     *     summary: array,
     *     rows: array
     * }
     */
    private function buildChinaLedgerPayload(Request $request, ChinaAiMylarPricingService $chinaAi): array
    {
        $months = $this->normalizeChinaLedgerMonths($request->input('months', []));
        $productId = $request->filled('product_id') ? (int) $request->input('product_id') : null;

        if ($months === []) {
            return [
                'error' => 'Select at least one month.',
                'months' => [],
                'product_id' => $productId,
                'product_label' => 'All products',
                'summary' => $this->emptyChinaLedgerSummary(),
                'rows' => [],
            ];
        }

        $missingTables = [];
        foreach ($months as $month) {
            $table = $this->chinaLedgerTableForMonth($month);
            if (!$table || !Schema::hasTable($table)) {
                $missingTables[] = $month;
            }
        }
        if ($missingTables !== [] && count($missingTables) === count($months)) {
            return [
                'error' => 'No imported DULUX month table found for: ' . implode(', ', $missingTables)
                    . '. Import the monthly DULUX file(s) first.',
                'months' => $months,
                'product_id' => $productId,
                'product_label' => 'All products',
                'summary' => $this->emptyChinaLedgerSummary(),
                'rows' => [],
            ];
        }

        $productLabel = 'All products';
        if ($productId) {
            $productLabel = (string) (UsCustomerOrderImg::where('id', $productId)->value('img_name') ?: ('#' . $productId));
        }

        $rows = $this->chinaLedgerRows($months, $productId, $chinaAi);
        $summary = [
            'orders' => $rows->count(),
            'above' => $rows->where('comparison', 'above')->count(),
            'below' => $rows->where('comparison', 'below')->count(),
            'equal' => $rows->where('comparison', 'equal')->count(),
            'missing_ai' => $rows->where('comparison', 'n/a')->count(),
        ];

        return [
            'error' => null,
            'months' => $months,
            'product_id' => $productId,
            'product_label' => $productLabel,
            'summary' => $summary,
            'rows' => $rows->map(function (array $row) {
                $row['job_date'] = $row['job_date']
                    ? Carbon::parse($row['job_date'])->format('Y-m-d')
                    : null;

                return $row;
            })->values()->all(),
        ];
    }

    /**
     * China AI v2 unit + China shipment + premium (same final math as calculate-price China AI v2 rows).
     *
     * @return array{
     *     unit_cost: float,
     *     shipment_cost: float,
     *     unit_cost_with_shipment: float,
     *     premium_percent: float,
     *     final_unit_cost: float,
     *     total_price: float|int,
     *     qty: int
     * }|null
     */
    private function chinaAiV2BreakdownForDetailTier(
        UsCustomerOrderLatestDetails $detail,
        int $tier,
        ChinaAiMylarPricingService $chinaAi,
        UsCustomerOrderControllerl $orderController
    ): ?array {
        $tier = max(1, min(3, $tier));
        $cacheKey = 'china_ai_v2_ledger:' . (int) $detail->id;

        $v2 = Cache::get($cacheKey);
        if (!is_array($v2) || empty($v2['success'])) {
            $v2 = $orderController->predictPouchPriceV2ForDetail($detail);
            if (!empty($v2['success']) && !empty($v2['data']['tiers'])) {
                Cache::put($cacheKey, $v2, now()->addHours(12));
            }
        }

        if (empty($v2['success']) || empty($v2['data']['tiers']) || !is_array($v2['data']['tiers'])) {
            return null;
        }

        $tierData = $v2['data']['tiers'][$tier - 1] ?? null;
        if (!is_array($tierData) || !isset($tierData['predicted_unit_price'])) {
            return null;
        }

        $unitCost = round((float) $tierData['predicted_unit_price'], 4);
        $qty = (int) ($tierData['quantity'] ?? 0);
        if ($qty < 1) {
            $qty = max(1, (int) round($detail->kitTierQty($tier)));
        }

        // Same shipment source as calculate-price China AI v2 rows: ERP ship_cost[tier]
        // from weight_calculate + shipment_cost2 (not chinaShipmentPerUnit alone).
        $shipmentCost = $this->chinaAiV2ShipmentPerUnit(
            $detail,
            $tier,
            $qty,
            $tierData,
            $chinaAi,
            $orderController
        );

        return $chinaAi->applyFinalUnitCost($unitCost, $shipmentCost, $qty, null) + [
            'qty' => $qty,
        ];
    }

    /**
     * Per-unit shipment matching china-production-cost-v2.blade.php (.shipment-per-unit-N).
     */
    private function chinaAiV2ShipmentPerUnit(
        UsCustomerOrderLatestDetails $detail,
        int $tier,
        int $qty,
        array $tierData,
        ChinaAiMylarPricingService $chinaAi,
        UsCustomerOrderControllerl $orderController
    ): float {
        static $shipmentPreparedQuotes = [];

        $order = $detail->main;
        if ($order) {
            $orderId = (int) $order->id;
            if (!isset($shipmentPreparedQuotes[$orderId])) {
                $order->loadMissing(['order_Detail']);
                $orderController->weight_calculate($order);
                $orderController->shipment_cost2($order);
                $shipmentPreparedQuotes[$orderId] = true;
            }

            $pricedDetail = collect($order->order_Detail)->firstWhere('id', (int) $detail->id) ?? $detail;
            $shipCosts = $pricedDetail->ship_cost ?? null;
            if (is_array($shipCosts) && isset($shipCosts[$tier - 1]) && is_numeric($shipCosts[$tier - 1])) {
                return round((float) $shipCosts[$tier - 1], 4);
            }
        }

        $weightKg = isset($tierData['weight_kg']) ? (float) $tierData['weight_kg'] : 0.0;
        if ($weightKg <= 0 && is_numeric($detail->area) && is_numeric($detail->thickness_micro)) {
            $unitGrams = (float) calculateWeightForMylor(
                (float) $detail->area,
                (float) $detail->thickness_micro,
                $detail,
                true
            );
            if ($unitGrams > 0 && $qty > 0) {
                $weightKg = (float) (int) ceil(($unitGrams * $qty) / 1000);
            }
        }

        $shipmentServiceId = $detail->ups_service
            ? (int) $detail->ups_service
            : (int) (optional($detail->shipmentService)->id ?: 9);

        return $chinaAi->chinaShipmentPerUnit($weightKg, max(1, $qty), $shipmentServiceId);
    }

    private function emptyChinaLedgerSummary(): array
    {
        return [
            'orders' => 0,
            'above' => 0,
            'below' => 0,
            'equal' => 0,
            'missing_ai' => 0,
        ];
    }

    private function buildChinaLedgerSpreadsheet(
        Collection $rows,
        array $summary,
        array $months,
        string $productLabel
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('China Ledger');

        $headers = [
            'Order No',
            'Job Date',
            'Product',
            'Tier',
            'China AI Unit Cost',
            'AI + Shipment',
            'Premium %',
            'China AI Final',
            'Sale Unit Cost',
            'Delta',
            'Vs China AI Final',
        ];
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $monthLabel = implode(', ', array_map(function ($ym) {
            try {
                return Carbon::createFromFormat('Y-m', $ym)->format('M Y');
            } catch (\Throwable $e) {
                return $ym;
            }
        }, $months));

        $sheet->mergeCells('A1:' . $lastCol . '1');
        $sheet->setCellValue('A1', 'China Ledger Report');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Calibri', 'size' => 18],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'indent' => 1,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(38);

        $sheet->mergeCells('A2:' . $lastCol . '2');
        $sheet->setCellValue(
            'A2',
            'Months: ' . $monthLabel
            . '   ·   Product: ' . $productLabel
            . '   ·   Generated: ' . now()->format('d M Y H:i')
        );
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['color' => ['rgb' => 'E2E8F0'], 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '115E59']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(24);

        $summaryLabels = [
            'Orders: ' . $summary['orders'],
            'Above AI: ' . $summary['above'],
            'Below AI: ' . $summary['below'],
            'Equal: ' . $summary['equal'],
            'AI unavailable: ' . $summary['missing_ai'],
        ];
        $sheet->mergeCells('A3:' . $lastCol . '3');
        $sheet->setCellValue('A3', implode('   |   ', $summaryLabels));
        $sheet->getStyle('A3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '0F172A'], 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECFDF5']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(24);

        $headerRow = 5;
        foreach ($headers as $index => $header) {
            $col = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue($col . $headerRow, $header);
        }
        $sheet->getStyle('A' . $headerRow . ':' . $lastCol . $headerRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '99F6E4'],
                ],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(28);
        $sheet->setAutoFilter('A' . $headerRow . ':' . $lastCol . $headerRow);
        $sheet->freezePane('A6');

        $moneyFormat = '"$"#,##0.0000';
        $percentFormat = '0.00"%"';
        $excelRow = $headerRow + 1;

        foreach ($rows as $item) {
            $fill = $excelRow % 2 === 0 ? 'F0FDFA' : 'FFFFFF';
            $comparison = (string) ($item['comparison'] ?? 'n/a');
            $comparisonLabel = match ($comparison) {
                'above' => 'Above',
                'below' => 'Below',
                'equal' => 'Equal',
                default => 'N/A',
            };
            $comparisonColor = match ($comparison) {
                'above' => '166534',
                'below' => '991B1B',
                'equal' => '334155',
                default => '92400E',
            };
            $comparisonFill = match ($comparison) {
                'above' => 'DCFCE7',
                'below' => 'FEE2E2',
                'equal' => 'E2E8F0',
                default => 'FEF3C7',
            };

            $values = [
                $item['order_no'] ?? '',
                $item['job_date'] ?? '',
                $item['product'] ?? '',
                'T' . ($item['approved_tier'] ?? ''),
                $item['china_ai_unit_cost'],
                $item['china_ai_unit_cost_with_shipment'],
                $item['premium_percent'],
                $item['china_ai_final_unit_cost'],
                $item['sale_unit_cost'],
                $item['delta'],
                $comparisonLabel,
            ];

            foreach ($values as $colIdx => $value) {
                $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                $cell = $sheet->getCell($col . $excelRow);
                if ($value === null || $value === '') {
                    $cell->setValue(null);
                } else {
                    $cell->setValue($value);
                }

                $style = [
                    'font' => ['name' => 'Calibri', 'size' => 10, 'color' => ['rgb' => '1E293B']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fill]],
                    'alignment' => [
                        'horizontal' => $colIdx <= 3
                            ? Alignment::HORIZONTAL_LEFT
                            : Alignment::HORIZONTAL_RIGHT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'D1FAE5'],
                        ],
                    ],
                ];
                $cell->getStyle()->applyFromArray($style);

                if (in_array($colIdx, [4, 5, 7, 8, 9], true) && is_numeric($value)) {
                    $cell->getStyle()->getNumberFormat()->setFormatCode($moneyFormat);
                } elseif ($colIdx === 6 && is_numeric($value)) {
                    $cell->getStyle()->getNumberFormat()->setFormatCode($percentFormat);
                }
            }

            if (isset($item['delta']) && is_numeric($item['delta'])) {
                $deltaCol = Coordinate::stringFromColumnIndex(10);
                $sheet->getStyle($deltaCol . $excelRow)->getFont()->getColor()
                    ->setRGB(((float) $item['delta']) >= 0 ? '166534' : '991B1B');
            }

            $cmpCol = Coordinate::stringFromColumnIndex(11);
            $sheet->getStyle($cmpCol . $excelRow)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => $comparisonColor]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $comparisonFill]],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->getRowDimension($excelRow)->setRowHeight(20);
            $excelRow++;
        }

        if ($rows->isEmpty()) {
            $sheet->mergeCells('A' . $excelRow . ':' . $lastCol . $excelRow);
            $sheet->setCellValue('A' . $excelRow, 'No matching Dulux / production orders for these filters.');
            $sheet->getStyle('A' . $excelRow)->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '64748B']],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
            $excelRow++;
        }

        $totalsRow = $excelRow;
        $sheet->setCellValue('A' . $totalsRow, 'Totals');
        $sheet->mergeCells('A' . $totalsRow . ':D' . $totalsRow);
        $sheet->setCellValue('E' . $totalsRow, 'Above ' . $summary['above']);
        $sheet->setCellValue('F' . $totalsRow, 'Below ' . $summary['below']);
        $sheet->setCellValue('G' . $totalsRow, 'Equal ' . $summary['equal']);
        $sheet->setCellValue('H' . $totalsRow, 'N/A ' . $summary['missing_ai']);
        $sheet->setCellValue('I' . $totalsRow, 'Orders ' . $summary['orders']);
        $sheet->mergeCells('I' . $totalsRow . ':' . $lastCol . $totalsRow);
        $sheet->getStyle('A' . $totalsRow . ':' . $lastCol . $totalsRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '334155'],
                ],
            ],
        ]);
        $sheet->getRowDimension($totalsRow)->setRowHeight(24);

        $widths = [14, 12, 28, 8, 16, 14, 12, 14, 14, 12, 16];
        foreach ($widths as $i => $width) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($width);
        }

        $sheet->getHeaderFooter()->setOddFooter('&LChina Ledger&C&P / &N&RPrint247');
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);

        return $spreadsheet;
    }

    /**
     * Month filter → POs from dulux_YYYY_MM → production orders by ref_order_id.
     * Does not use dulux_combines.
     *
     * @param  string[]  $months  YYYY-MM
     */
    private function chinaLedgerRows(array $months, ?int $productId, ChinaAiMylarPricingService $chinaAi): Collection
    {
        $pos = $this->chinaLedgerPosForMonths($months);
        if ($pos === []) {
            return collect();
        }

        $query = DB::table('us_customer_order as uco')
            ->join('us_customer_order_latest_details as d', 'd.order_no', '=', 'uco.order_no')
            ->leftJoin('us_customer_order_img as img', 'img.id', '=', 'd.image')
            ->leftJoin('invoice_details as inv', 'inv.id', '=', 'uco.invoice_detail_id')
            ->whereNull('uco.deleted_at')
            ->whereNull('d.deleted_at')
            ->whereIn('uco.ref_order_id', $pos)
            ->orderBy('uco.job_date')
            ->orderBy('uco.ref_order_id')
            ->select([
                'd.id as detail_id',
                'uco.id as production_order_id',
                'uco.ref_order_id',
                'uco.order_no',
                'uco.job_date',
                'uco.image as order_image',
                'd.image as detail_image',
                'd.type as detail_type',
                'd.selected_tier',
                'd.unit_cost1',
                'd.unit_cost2',
                'd.unit_cost3',
                'd.sku_qty1',
                'd.sku_qty2',
                'd.sku_qty3',
                'img.img_name as product_name',
                'inv.selectedtier as invoice_selected_tier',
            ]);

        if ($productId) {
            $query->where('uco.image', $productId);
        }

        $rawRows = $query->get();
        $detailIds = $rawRows->pluck('detail_id')->unique()->filter()->values()->all();
        $details = $detailIds === []
            ? collect()
            : UsCustomerOrderLatestDetails::with([
                'main.order_Detail',
                'usOrderdelImg',
                'material',
                'all_finishing.finish_name.attribute',
                'shipmentService',
            ])
                ->whereIn('id', $detailIds)
                ->get()
                ->keyBy('id');

        $orderController = app(UsCustomerOrderControllerl::class);

        return $rawRows->map(function ($row) use ($details, $chinaAi, $orderController) {
            $tier = $this->resolveApprovedTier(
                $row->invoice_selected_tier,
                $row->selected_tier
            );
            $salePrice = $this->tierUnitCost($row, $tier);
            $detail = $details->get($row->detail_id);
            $ai = $detail
                ? $this->chinaAiV2BreakdownForDetailTier($detail, $tier, $chinaAi, $orderController)
                : null;

            $finalAi = $ai['final_unit_cost'] ?? null;
            $comparison = 'n/a';
            $delta = null;
            if ($finalAi !== null && $salePrice !== null) {
                $delta = round((float) $salePrice - (float) $finalAi, 4);
                if ($delta > 0) {
                    $comparison = 'above';
                } elseif ($delta < 0) {
                    $comparison = 'below';
                } else {
                    $comparison = 'equal';
                }
            }

            return [
                'order_no' => $row->ref_order_id,
                'production_order_no' => $row->order_no,
                'job_date' => $row->job_date,
                'product' => $row->product_name ?: ('#' . ($row->detail_image ?: $row->order_image)),
                'approved_tier' => $tier,
                'china_ai_unit_cost' => $ai['unit_cost'] ?? null,
                'china_ai_unit_cost_with_shipment' => $ai['unit_cost_with_shipment'] ?? null,
                'premium_percent' => $ai['premium_percent'] ?? null,
                'china_ai_final_unit_cost' => $finalAi,
                'sale_unit_cost' => $salePrice,
                'delta' => $delta,
                'comparison' => $comparison,
            ];
        })->values();
    }

    /**
     * Collect unique order refs (POs) from imported monthly tables, e.g. Sep 2026 → dulux_2026_09.
     *
     * @param  string[]  $months  YYYY-MM
     * @return string[]
     */
    private function chinaLedgerPosForMonths(array $months): array
    {
        $pos = [];

        foreach ($months as $month) {
            $table = $this->chinaLedgerTableForMonth($month);
            if (!$table || !Schema::hasTable($table)) {
                continue;
            }

            $tablePos = DB::table($table)
                ->whereNotNull('po')
                ->where('po', '!=', '')
                ->distinct()
                ->pluck('po');

            foreach ($tablePos as $po) {
                $parts = $this->combinedPoParts((string) $po);
                if ($parts === []) {
                    $normalized = $this->normalizePo($po);
                    if ($normalized !== '') {
                        $pos[] = $normalized;
                    }
                    continue;
                }
                foreach ($parts as $part) {
                    $pos[] = $part;
                }
            }
        }

        return array_values(array_unique($pos));
    }

    private function chinaLedgerTableForMonth(string $month): ?string
    {
        if (!preg_match('/^(\d{4})-(\d{2})$/', $month, $matches)) {
            return null;
        }

        $table = self::TABLE_PREFIX . $matches[1] . '_' . $matches[2];

        return $this->isDuluxTableName($table) ? $table : null;
    }

    /**
     * @param  mixed  $invoiceTier
     * @param  mixed  $detailSelectedTierJson
     */
    private function resolveApprovedTier($invoiceTier, $detailSelectedTierJson): int
    {
        $invoiceTier = (int) $invoiceTier;
        if ($invoiceTier >= 1 && $invoiceTier <= 3) {
            return $invoiceTier;
        }

        $tiers = json_decode((string) $detailSelectedTierJson, true);
        if (is_array($tiers)) {
            foreach ($tiers as $tier) {
                $tier = (int) $tier;
                if ($tier >= 1 && $tier <= 3) {
                    return $tier;
                }
            }
        }

        return 1;
    }

    private function tierUnitCost(object $row, int $tier): ?float
    {
        $column = 'unit_cost' . $tier;
        if (!isset($row->{$column}) || $row->{$column} === null || $row->{$column} === '') {
            return null;
        }

        return round((float) $row->{$column}, 4);
    }

    /**
     * @param  mixed  $months
     * @return string[] YYYY-MM
     */
    private function normalizeChinaLedgerMonths($months): array
    {
        $months = is_array($months) ? $months : [$months];
        $normalized = [];
        foreach ($months as $month) {
            $month = trim((string) $month);
            if (preg_match('/^\d{4}-\d{2}$/', $month)) {
                $normalized[] = $month;
            }
        }

        return array_values(array_unique($normalized));
    }

    /**
     * Prefer imported dulux_YYYY_MM tables; fall back to last 24 calendar months.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function chinaLedgerMonthOptions(): array
    {
        $options = [];
        foreach ($this->importedTables() as $table) {
            if (!preg_match('/^dulux_(\d{4})_(\d{2})$/', (string) $table, $matches)) {
                continue;
            }
            $value = $matches[1] . '-' . $matches[2];
            $options[$value] = [
                'value' => $value,
                'label' => Carbon::createFromDate((int) $matches[1], (int) $matches[2], 1)->format('M Y')
                    . ' (' . $table . ')',
            ];
        }

        if ($options !== []) {
            krsort($options);

            return array_values($options);
        }

        $fallback = [];
        $cursor = Carbon::now()->startOfMonth();
        for ($i = 0; $i < 24; $i++) {
            $fallback[] = [
                'value' => $cursor->format('Y-m'),
                'label' => $cursor->format('M Y'),
            ];
            $cursor->subMonth();
        }

        return $fallback;
    }
}
