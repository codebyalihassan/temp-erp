<?php

namespace App\Http\Controllers\API;

use App\FinishingOption;
use App\FinishingSourcePrice;
use App\Http\Controllers\Controller;
use App\Models\InvoiceDetail;
use App\Models\Location;
use App\Models\UsCustomerOrder;
use App\Models\UsEstimateInvoiceDetails;
use App\Models\UsOrderMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class GoogleSheetController extends Controller
{
    /** Same IDs as `update()` export (CMX 4 / 6 color). */
    private const MACHINE_CMX_4_COLOR = 27;

    private const MACHINE_CMX_6_COLOR = 28;

    /** DB apply (finishing-prices-sync-apply) ke liye static password — UI se `apply_password` bhejo. */
    private const FINISHING_PRICES_SYNC_APPLY_PASSWORD = '12345';

    /**
     * Google Sheets `values.update` payload — request body use nahi hota; yahan edit karein.
     *
     * @var array{spreadsheet_id: string, range: string, values: array<int, array<int, mixed>>, value_input_option: string}
     */
    private static $sheetUpdateConfig = [
        // URL se sirf /d/KE_YAHAN_HAI/edit wala ID — &range= ya doosre query params mat jodein
        'spreadsheet_id' => '1uuFy2Pqo_bmgXjH0ywFw5SybtHM5LHzoCR4CDz0nKa8',
        // Sheet name + optional anchor; actual end cell is derived from $values (must cover all columns/rows).
        'range' => 'Sheet1!A1:C1',
        'values' => [
            ['Col A', 'Col B', 'Col C'],
        ],
        'value_input_option' => 'USER_ENTERED',
    ];

    private function credentialsPath(): string
    {
        // Prefer explicit config, otherwise fall back to known filenames in /public.
        $configured = env('GOOGLE_SHEETS_CREDENTIALS');
        if (is_string($configured) && trim($configured) !== '') {
            // Support both absolute and relative paths
            return str_starts_with($configured, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:\\\\/', $configured)
                ? $configured
                : base_path($configured);
        }

        $candidates = [
            storage_path('app/credentials/google-sheets.json'),
            storage_path('app/credentials/legacy-service.json'),
            storage_path('app/credentials/legacy-service2.json'),
        ];

        foreach ($candidates as $path) {
            if (File::exists($path)) {
                return $path;
            }
        }

        // Default to the first candidate for clearer error output
        return $candidates[0];
    }

    private function makeSheetsService(): \Google_Service_Sheets
    {
        $credentialsPath = $this->credentialsPath();
        if (!File::exists($credentialsPath)) {
            abort(500, "Google credentials file not found at: {$credentialsPath}");
        }

        $client = new \Google_Client();
        $client->setApplicationName(config('app.name') . ' Google Sheets');
        $client->setScopes([\Google_Service_Sheets::SPREADSHEETS]);
        $client->setAuthConfig($credentialsPath);
        $client->setAccessType('offline');

        return new \Google_Service_Sheets($client);
    }

    /**
     * @param array<int, array<int, mixed>> $values Row-major 2D cell values
     */
    private function makeSheetsValueRange(array $values): object
    {
        if (class_exists(\Google\Service\Sheets\ValueRange::class)) {
            // Constructor path avoids oddities some clients have with setValues() + null skipping.
            return new \Google\Service\Sheets\ValueRange([
                'values' => $values,
            ]);
        }

        return new \Google_Service_Sheets_ValueRange([
            'values' => $values,
        ]);
    }

    private function makeClearValuesRequest(): object
    {
        if (class_exists(\Google\Service\Sheets\ClearValuesRequest::class)) {
            return new \Google\Service\Sheets\ClearValuesRequest();
        }

        return new \Google_Service_Sheets_ClearValuesRequest();
    }

    private function sheetNameFromConfiguredRange(string $configuredRange): string
    {
        $sheet = 'Sheet1';
        if (strpos($configuredRange, '!') !== false) {
            $sheetPart = explode('!', $configuredRange, 2)[0];
            $sheetPart = trim($sheetPart);
            if ($sheetPart !== '' && substr($sheetPart, 0, 1) === "'") {
                $sheetPart = str_replace("''", "'", substr($sheetPart, 1, -1));
            }
            $sheet = $sheetPart;
        } else {
            $sheet = trim($configuredRange, " '");
        }

        return $sheet;
    }

    /**
     * $startRow se neeche tak cells clear — full update se pehle purana data hataane ke liye ($startRow = 1 = poora block).
     */
    private function clearSheetValuesFromRow(\Google_Service_Sheets $service, string $spreadsheetId, string $configuredRange, int $startRow, int $endRow = 10000): void
    {
        if ($startRow < 1) {
            return;
        }

        $sheet = $this->sheetNameFromConfiguredRange($configuredRange);
        $quoted = $this->quoteSheetTitleForRange($sheet);
        $range = $quoted . '!A' . $startRow . ':ZZ' . $endRow;

        $service->spreadsheets_values->clear(
            $spreadsheetId,
            $range,
            $this->makeClearValuesRequest()
        );
    }

    /**
     * Sheets REST API expects JSON arrays of arrays. Sparse PHP arrays (e.g. [0=>a, 3=>b]) encode as JSON objects
     * and the API returns "Unknown name \"0\"" — pad each row to 0..maxCols-1.
     *
     * Google’s PHP ValueRange docs: null cells are skipped when serializing; skipped entries leave gaps, so
     * json_encode turns rows into objects. Use '' for empty cells instead of null.
     *
     * @param array<int, mixed> $rows
     * @return array<int, array<int, mixed>>
     */
    private function normalizeSheetRowsForApi(array $rows): array
    {
        $maxCols = 0;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            foreach ($row as $k => $_) {
                if (is_int($k)) {
                    $maxCols = max($maxCols, $k + 1);
                } elseif (is_string($k) && ctype_digit($k)) {
                    $maxCols = max($maxCols, (int) $k + 1);
                }
            }
        }

        $out = [];
        foreach ($rows as $row) {
            $r = is_array($row) ? $row : [];
            $dense = [];
            for ($c = 0; $c < $maxCols; $c++) {
                $v = array_key_exists($c, $r) ? $r[$c] : '';
                $dense[] = $v === null ? '' : $v;
            }
            $out[] = array_values($dense);
        }

        return array_values($out);
    }

    /**
     * Build A1 range from configured sheet + data size (avoids 400 when config says A1:C1 but data has more columns).
     *
     * @param array<int, array<int, mixed>> $values
     * @param int $startRow 1-based sheet row where this block starts (default 1 = A1 se)
     */
    private function updateRangeForValues(string $configuredRange, array $values, int $startRow = 1): string
    {
        if ($values === []) {
            return $configuredRange;
        }

        $sheet = $this->sheetNameFromConfiguredRange($configuredRange);

        $numRows = count($values);
        $numCols = 0;
        foreach ($values as $row) {
            $numCols = max($numCols, is_array($row) ? count($row) : 0);
        }
        if ($numCols < 1) {
            return $configuredRange;
        }

        $endCol = $this->columnIndexToLetters($numCols - 1);
        $endRow = $startRow + $numRows - 1;

        return $this->quoteSheetTitleForRange($sheet) . '!A' . $startRow . ':' . $endCol . $endRow;
    }

    /**
     * A1 range for a whole tab: use the tab title only (no "!A1"), e.g. Sheet1 or 'My Tab'.
     * @see https://developers.google.com/sheets/api/guides/concepts#a1_notation
     */
    private function quoteSheetTitleForRange(string $title): string
    {
        $title = trim($title);
        if ($title === '') {
            return $title;
        }
        if (preg_match('/^[\w\-\.]+$/u', $title)) {
            return $title;
        }

        return "'" . str_replace("'", "''", $title) . "'";
    }

    /**
     * Row-major (Google default) → column-major: each inner array is one column top-to-bottom.
     */
    private function rowsToColumns(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $maxCols = 0;
        foreach ($rows as $row) {
            $maxCols = max($maxCols, is_array($row) ? count($row) : 0);
        }

        $columns = array_fill(0, $maxCols, []);
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            for ($c = 0; $c < $maxCols; $c++) {
                $columns[$c][] = array_key_exists($c, $row) ? $row[$c] : null;
            }
        }

        return $columns;
    }

    /**
     * Har row ko same width tak null se pad kare (khali cells = null).
     */
    private function padRowsToMaxWidth(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $maxCols = 0;
        foreach ($rows as $row) {
            $maxCols = max($maxCols, is_array($row) ? count($row) : 0);
        }

        $out = [];
        foreach ($rows as $row) {
            $r = is_array($row) ? $row : [];
            $padded = array_pad(array_slice($r, 0, $maxCols), $maxCols, null);
            $out[] = $padded;
        }

        return $out;
    }

    /**
     * Pehli row = headings; baqi rows ko heading keys ke sath objects, missing = null.
     */
    private function buildRecordsByHeaders(array $rows): array
    {
        if ($rows === []) {
            return [
                'headers' => [],
                'header_labels' => [],
                'records' => [],
            ];
        }

        $headerLabels = array_shift($rows);
        if (!is_array($headerLabels)) {
            $headerLabels = [];
        }

        $maxCols = count($headerLabels);
        foreach ($rows as $r) {
            if (is_array($r)) {
                $maxCols = max($maxCols, count($r));
            }
        }

        $headerLabels = array_pad($headerLabels, $maxCols, null);
        $keys = $this->makeUniqueHeaderKeysFromLabels($headerLabels);

        $records = [];
        foreach ($rows as $row) {
            $row = is_array($row) ? $row : [];
            $padded = array_pad(array_slice($row, 0, $maxCols), $maxCols, null);
            $assoc = [];
            foreach ($keys as $i => $key) {
                $assoc[$key] = $padded[$i] ?? null;
            }
            $records[] = $assoc;
        }

        return [
            'headers' => $keys,
            'header_labels' => $headerLabels,
            'records' => $records,
        ];
    }

    /**
     * 0-based index → Excel jaisa column letter (A, B, … Z, AA, AB, …).
     */
    private function columnIndexToLetters(int $zeroBasedIndex): string
    {
        $n = $zeroBasedIndex + 1;
        $letters = '';
        while ($n > 0) {
            $n--;
            $letters = chr(65 + ($n % 26)) . $letters;
            $n = intdiv($n, 26);
        }

        return $letters;
    }

    /**
     * JSON object keys ke liye unique headings (duplicate headings → "Name (2)", ...).
     * Khali heading par __col_0 ki jagah A, B, C … letters.
     */
    private function makeUniqueHeaderKeysFromLabels(array $labels): array
    {
        $keys = [];
        $seen = [];

        foreach ($labels as $i => $label) {
            if ($label === null || $label === '') {
                $base = $this->columnIndexToLetters($i);
            } else {
                $base = (string) $label;
            }

            $key = $base;
            $n = 2;
            while (isset($seen[$key])) {
                $key = $base . ' (' . $n . ')';
                $n++;
            }
            $seen[$key] = true;
            $keys[] = $key;
        }

        return $keys;
    }

    /**
     * Header order mein column-wise arrays (har column = top se bottom values, nulls ke sath).
     */
    private function recordsToColumnsByHeaders(array $headerKeys, array $records): array
    {
        $columns = [];
        foreach ($headerKeys as $key) {
            $col = [];
            foreach ($records as $rec) {
                $col[] = is_array($rec) && array_key_exists($key, $rec) ? $rec[$key] : null;
            }
            $columns[] = $col;
        }

        return $columns;
    }

    /**
     * List tab titles + ids (gid) for a spreadsheet — use this when "full sheet" returns [].
     */
    public function sheetTitles(Request $request)
    {
        $validated = $request->validate([
            'spreadsheet_id' => ['required', 'string'],
        ]);

        $service = $this->makeSheetsService();
        $spreadsheet = $service->spreadsheets->get($validated['spreadsheet_id'], [
            'fields' => 'sheets(properties(sheetId,title))',
        ]);

        $sheets = [];
        foreach ($spreadsheet->getSheets() ?? [] as $sheet) {
            $props = $sheet->getProperties();
            if ($props) {
                $sheets[] = [
                    'sheetId' => $props->getSheetId(),
                    'title' => $props->getTitle(),
                ];
            }
        }

        return response()->json([
            'status' => 'success',
            'sheets' => $sheets,
        ]);
    }

    public function get(Request $request)
    {
        $validated = $request->validate([
            'spreadsheet_id' => ['required', 'string'],
            'range' => ['required_without:sheet', 'nullable', 'string'], // e.g. TabName!A1:C10
            'sheet' => ['required_without:range', 'nullable', 'string'], // whole tab: tab title only
            'layout' => ['nullable', 'in:rows,columns,both'], // row-wise / column-wise / both
            'by_headers' => ['nullable'], // 1 = pehli row headings, records mein null padding
            'pad_nulls' => ['nullable'], // 1 = raw rows ko max width tak null se pad
        ]);

        if (!empty($validated['range'])) {
            $a1Range = $validated['range'];
        } else {
            $a1Range = $this->quoteSheetTitleForRange($validated['sheet']);
        }

        $layout = $validated['layout'] ?? 'rows';
        $byHeaders = $request->boolean('by_headers');
        $padNulls = $request->boolean('pad_nulls');

        $service = $this->makeSheetsService();
        $response = $service->spreadsheets_values->get($validated['spreadsheet_id'], $a1Range);

        $rawRows = $response->getValues() ?? [];

        $payload = [
            'status' => 'success',
            'range_used' => $a1Range,
            'layout' => $layout,
            'by_headers' => $byHeaders,
        ];

        if ($byHeaders) {
            $built = $this->buildRecordsByHeaders($rawRows);
            $headerKeys = $built['headers'];
            $records = $built['records'];

            $payload['headers'] = $headerKeys;
            $payload['header_labels'] = $built['header_labels'];
            $payload['records'] = $records;

            $columnsByHeader = $this->recordsToColumnsByHeaders($headerKeys, $records);

            if ($layout === 'columns') {
                $payload['data'] = $columnsByHeader;
            } elseif ($layout === 'both') {
                $payload['rows'] = $records;
                $payload['columns'] = $columnsByHeader;
                $payload['data'] = $records;
            } else {
                $payload['data'] = $records;
            }

            return response()->json($payload);
        }

        $rows = $padNulls ? $this->padRowsToMaxWidth($rawRows) : $rawRows;
        $columns = $this->rowsToColumns($rows);

        if ($layout === 'columns') {
            $payload['data'] = $columns;
        } elseif ($layout === 'both') {
            $payload['rows'] = $rows;
            $payload['columns'] = $columns;
            $payload['data'] = $rows;
        } else {
            $payload['data'] = $rows;
        }
        foreach ($rows as $key=>$row){
            if($row[1]!=null){
                $orderIds = explode('-', $row[1]);
                $orderforms = UsCustomerOrder::whereIn('ref_order_id', $orderIds)
                    ->with(['inv_detail.invoice_main', 'inv_detail.query_detail'])
                    ->get();
                $total = 0;
                $totalShipmentKg = 0;
                $refs = [];
                foreach ($orderforms as $order) {
                    $total += @$order->inv_detail->line_total;
                    $refs[] = $order->ref_order_id;
                    try {
                        $kg = $this->shipmentActualKgFromInvoiceDetail($order->inv_detail);
                        if ($kg !== null) {
                            $totalShipmentKg += $kg;
                        }
                    } catch (\Throwable $e) {
                        // invoicing / RFQ payload missing — skip weight for this order
                    }
                }
                $rows[$key]['invoice_price'] = $total;
                $rows[$key]['weight'] = round($totalShipmentKg, 3);
                // Remove everything except numbers and decimals
                $val1 = (float) filter_var($row[3], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                $val2 = (float) filter_var($row[4], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);

                $diff = abs($val1 - $val2);

                if($diff <= 20){
                    // This will now work even if the input was "320 mm" or "280 micron"
                    $rows[$key]['change'] = "ignore";
                } else {
                    $rows[$key]['change'] = "diff";
                }
//                $rows[$key]['order_ref'] = implode('--', $refs);
            }else{
                $rows[$key]['invoice_price']=0;
                $rows[$key]['weight'] = 0;
            }
        }
        $fileName = 'orders.csv';

        // Headers for download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="'.$fileName.'"');

        // Open output stream
        $output = fopen('php://output', 'w');

        // Optional: Add header row
        if (!empty($rows)) {
            fputcsv($output, array_keys($rows[0]));
        }

        // Add data
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }

        fclose($output);
        exit;
        return response()->json($payload);
    }

    public function append(Request $request)
    {
        $validated = $request->validate([
            'spreadsheet_id' => ['required', 'string'],
            'range' => ['required', 'string'], // e.g. Sheet1!A:C
            'values' => ['required', 'array'], // 2D array: [[...], [...]]
            'value_input_option' => ['nullable', 'in:RAW,USER_ENTERED'],
        ]);

        $service = $this->makeSheetsService();

        $body = new \Google_Service_Sheets_ValueRange([
            'values' => $validated['values'],
        ]);

        $params = [
            'valueInputOption' => $validated['value_input_option'] ?? 'USER_ENTERED',
            'insertDataOption' => 'INSERT_ROWS',
        ];

        $result = $service->spreadsheets_values->append(
            $validated['spreadsheet_id'],
            $validated['range'],
            $body,
            $params
        );

        return response()->json([
            'status' => 'success',
            'updates' => $result->getUpdates(),
        ]);
    }

    public function update()
    {
        $c = self::$sheetUpdateConfig;
        if (!is_string($c['spreadsheet_id'] ?? null) || trim($c['spreadsheet_id']) === '') {
            abort(500, 'Set GoogleSheetController::$sheetUpdateConfig[\'spreadsheet_id\'] to your Google Sheet ID.');
        }

        $service = $this->makeSheetsService();

        $location=Location::find(6);
        $finishing_ids=$location->location_wise_finishing()->pluck('finishing_id')->toArray();
        $material_ids=$location->location_wise_material()->pluck('material_id')->toArray();

        $finishing=FinishingOption::where('file_type',2)->where('status_active',1)->whereIn('id',$finishing_ids)->get();
        $jobs_data[0][0]="#";
        $jobs_data[0][3]="CMX_4_Color";
        $jobs_data[0][5]="CMX_6_Color";
        $jobs_data[0][7]="Standard Time";
        $jobs_data[1][0]="Id";
        $jobs_data[1][1]="Type";
        $jobs_data[1][2]="Name";
        $jobs_data[1][3]="Startup";
        $jobs_data[1][4]="per 1000";
        $jobs_data[1][5]="Startup";
        $jobs_data[1][6]="per 1000";
        $jobs_data[1][7]="Standard";
        $jobs_data[1][8]="Qty Wise";
        $xcount=1;
        foreach ($finishing as $key=>$finish){
//            dd($finish);
            $xcount++;
            $jobs_data[$xcount][0]=$finish->id;
            $jobs_data[$xcount][1]='finishes';
            $jobs_data[$xcount][2]=$finish->name;
            $color4=FinishingSourcePrice::where('finishing_id',$finish->id)->where('type','finishes')->where('machine_id',self::MACHINE_CMX_4_COLOR)->first();
            if($color4){
                $jobs_data[$xcount][3]=$color4->startup_price;
                $jobs_data[$xcount][4]=$color4->sheet_price*1000;
            }
            $color6=FinishingSourcePrice::where('finishing_id',$finish->id)->where('type','finishes')->where('machine_id',self::MACHINE_CMX_6_COLOR)->first();
            if($color6){
                $jobs_data[$xcount][5]=$color6->startup_price;
                $jobs_data[$xcount][6]=$color6->sheet_price*1000;
            }
        }
        $products=UsOrderMaterial::where('active',1)->where('type',2)->whereIn('id',$material_ids)->get();
        foreach ($products as $product){
            $xcount++;
            $jobs_data[$xcount][0]=$product->id;
            $jobs_data[$xcount][1]='material';
            $jobs_data[$xcount][2]=$product->product_name;
            $color4=FinishingSourcePrice::where('finishing_id',$product->id)->where('type','material')->where('machine_id',self::MACHINE_CMX_4_COLOR)->first();
            if($color4){
                $jobs_data[$xcount][3]=$color4->startup_price;
                $jobs_data[$xcount][4]=$color4->sheet_price*1000;
            }
            $color6=FinishingSourcePrice::where('finishing_id',$product->id)->where('type','material')->where('machine_id',self::MACHINE_CMX_6_COLOR)->first();
            if($color6){
                $jobs_data[$xcount][5]=$color6->startup_price;
                $jobs_data[$xcount][6]=$color6->sheet_price*1000;
            }
        }


        $values = $this->normalizeSheetRowsForApi($jobs_data);

        $this->clearSheetValuesFromRow($service, $c['spreadsheet_id'], $c['range'], 1);

        $params = [
            'valueInputOption' => in_array($c['value_input_option'] ?? 'USER_ENTERED', ['RAW', 'USER_ENTERED'], true)
                ? $c['value_input_option']
                : 'USER_ENTERED',
        ];

        if ($values === []) {
            return response()->json([
                'status' => 'success',
                'message' => 'Sheet cleared; no rows to write.',
            ]);
        }

        $range = $this->updateRangeForValues($c['range'], $values);
        $body = $this->makeSheetsValueRange($values);

        $result = $service->spreadsheets_values->update(
            $c['spreadsheet_id'],
            $range,
            $body,
            $params
        );

        return response()->json([
            'status' => 'success',
            'updatedCells' => $result->getUpdatedCells(),
            'updatedRange' => $result->getUpdatedRange(),
        ]);
    }

    /**
     * Admin UI: sheet se DB sync — pehle preview, phir apply.
     */
    public function finishingPricesSheetSyncPage()
    {
        $c = self::$sheetUpdateConfig;

        return view('vendor.voyager.google-sheets.finishing-prices-sync', [
            'defaultSpreadsheetId' => $c['spreadsheet_id'] ?? '',
            'defaultRange' => $this->defaultSheetReadRangeForFinishingSync(),
            'previewUrl' => url('api/google-sheets/finishing-prices-sync-preview'),
            'applyUrl' => url('api/google-sheets/finishing-prices-sync-apply'),
        ]);
    }

    /**
     * Sheet → DB sync: pehle GET se dekh lo kya change hoga (preview), phir POST se apply.
     * Columns `update()` jaisi: row 0–1 headers, data row se Id, Type, Name, [4c startup, 4c per1000, 6c startup, 6c per1000].
     */
    public function finishingPricesSyncPreview(Request $request)
    {
        $result = $this->buildFinishingPricesSyncDiff($request, false);

        return response()->json($result);
    }

    public function finishingPricesSyncApply(Request $request)
    {
        $request->validate([
            'apply_password' => ['required', 'string'],
            'spreadsheet_id' => ['nullable', 'string'],
            'range' => ['nullable', 'string'],
            'finishing_id' => ['nullable', 'integer'],
        ]);

        $pwdIn = trim((string) $request->input('apply_password'));
        if (!hash_equals(self::FINISHING_PRICES_SYNC_APPLY_PASSWORD, $pwdIn)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Apply password galat hai.',
            ], 403);
        }

        $result = $this->buildFinishingPricesSyncDiff($request, true);

        return response()->json($result);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFinishingPricesSyncDiff(Request $request, bool $apply): array
    {
        $c = self::$sheetUpdateConfig;
        $validated = $request->validate([
            'spreadsheet_id' => ['nullable', 'string'],
            'range' => ['nullable', 'string'],
            'finishing_id' => ['nullable', 'integer'],
        ]);

        $spreadsheetId = is_string($validated['spreadsheet_id'] ?? null) && trim($validated['spreadsheet_id']) !== ''
            ? $validated['spreadsheet_id']
            : ($c['spreadsheet_id'] ?? '');
        if (!is_string($spreadsheetId) || trim($spreadsheetId) === '') {
            abort(500, 'Set spreadsheet_id (request) or GoogleSheetController::$sheetUpdateConfig[\'spreadsheet_id\'].');
        }

        $a1Range = is_string($validated['range'] ?? null) && trim($validated['range']) !== ''
            ? $validated['range']
            : $this->defaultSheetReadRangeForFinishingSync();

        $filterFinishingId = $validated['finishing_id'] ?? null;

        $service = $this->makeSheetsService();
        $response = $service->spreadsheets_values->get($spreadsheetId, $a1Range);
        $rawRows = $response->getValues() ?? [];

        if (count($rawRows) < 3) {
            return [
                'status' => 'success',
                'apply' => $apply,
                'message' => 'Sheet mein data rows nahi (kam az kam 2 header + 1 data row chahiye).',
                'changes' => [],
                'warnings' => [],
                'updated_rows' => 0,
            ];
        }

        $dataRows = array_slice($rawRows, 2);
        $changes = [];
        $warnings = [];
        $updatedRows = 0;

        foreach ($dataRows as $sheetRowIndex => $row) {
            $row = is_array($row) ? $row : [];
            $row = array_pad($row, 7, '');
            $finishingId = $this->parseSheetIntId($row[0] ?? null);
            if ($finishingId === null) {
                continue;
            }
            if ($filterFinishingId !== null && $finishingId !== $filterFinishingId) {
                continue;
            }

            $type = strtolower(trim((string) ($row[1] ?? '')));
            if (!in_array($type, ['finishes', 'material'], true)) {
                continue;
            }

            $name = $row[2] ?? '';

            $pairs = [
                ['machine_id' => self::MACHINE_CMX_4_COLOR, 'label' => 'CMX_4_Color', 'startupCol' => 3, 'per1000Col' => 4],
                ['machine_id' => self::MACHINE_CMX_6_COLOR, 'label' => 'CMX_6_Color', 'startupCol' => 5, 'per1000Col' => 6],
            ];

            foreach ($pairs as $pair) {
                $startupNew = $this->parseSheetNumericCell($row[$pair['startupCol']] ?? null);
                $per1000New = $this->parseSheetNumericCell($row[$pair['per1000Col']] ?? null);

                if ($startupNew === null && $per1000New === null) {
                    continue;
                }

                $priceRow = FinishingSourcePrice::where('finishing_id', $finishingId)
                    ->where('type', $type)
                    ->where('machine_id', $pair['machine_id'])
                    ->first();

                if (!$priceRow) {
                    $warnings[] = [
                        'finishing_id' => $finishingId,
                        'type' => $type,
                        'name' => $name,
                        'machine_id' => $pair['machine_id'],
                        'machine' => $pair['label'],
                        'message' => 'finishing_source_prices mein row nahi mili (export jaisa first() match).',
                    ];

                    continue;
                }

                $fieldChanges = [];
                if ($startupNew !== null && $this->floatDiffers((float) $priceRow->startup_price, $startupNew)) {
                    $fieldChanges['startup_price'] = [
                        'old' => $this->roundMoney((float) $priceRow->startup_price),
                        'new' => $this->roundMoney($startupNew),
                    ];
                }
                if ($per1000New !== null) {
                    $newSheetPrice = $per1000New / 1000.0;
                    if ($this->floatDiffers((float) $priceRow->sheet_price, $newSheetPrice)) {
                        $fieldChanges['sheet_price'] = [
                            'old' => $this->roundMoney((float) $priceRow->sheet_price),
                            'new' => $this->roundMoney($newSheetPrice),
                            'per_1000_display_old' => $this->roundMoney((float) $priceRow->sheet_price * 1000.0),
                            'per_1000_display_new' => $this->roundMoney($per1000New),
                        ];
                    }
                }

                if ($fieldChanges === []) {
                    continue;
                }

                $changeEntry = [
                    'finishing_id' => $finishingId,
                    'type' => $type,
                    'name' => $name,
                    'machine_id' => $pair['machine_id'],
                    'machine' => $pair['label'],
                    'finishing_source_price_id' => $priceRow->id,
                    'fields' => $fieldChanges,
                ];
                $changes[] = $changeEntry;

                if ($apply) {
                    if (isset($fieldChanges['startup_price'])) {
                        $priceRow->startup_price = $startupNew;
                    }
                    if (isset($fieldChanges['sheet_price'])) {
                        $priceRow->sheet_price = $per1000New / 1000.0;
                    }
                    $priceRow->save();
                    $updatedRows++;
                }
            }
        }

        return [
            'status' => 'success',
            'apply' => $apply,
            'spreadsheet_id' => $spreadsheetId,
            'range_used' => $a1Range,
            'finishing_id_filter' => $filterFinishingId,
            'summary' => [
                'change_groups' => count($changes),
                'warnings' => count($warnings),
                'db_rows_updated' => $apply ? $updatedRows : 0,
            ],
            'changes' => $changes,
            'warnings' => $warnings,
        ];
    }

    private function defaultSheetReadRangeForFinishingSync(): string
    {
        $c = self::$sheetUpdateConfig;
        $sheet = $this->sheetNameFromConfiguredRange($c['range'] ?? 'Sheet1');

        return $this->quoteSheetTitleForRange($sheet) . '!A1:Z10000';
    }

    /** @param mixed $v */
    private function parseSheetIntId($v): ?int
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_int($v)) {
            return $v;
        }
        if (is_float($v)) {
            return (int) $v;
        }
        $s = trim((string) $v);
        if ($s === '' || !ctype_digit($s)) {
            return null;
        }

        return (int) $s;
    }

    /** @param mixed $v */
    private function parseSheetNumericCell($v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return (float) $v;
        }
        $s = str_replace([',', ' '], '', trim((string) $v));
        if ($s === '' || !is_numeric($s)) {
            return null;
        }

        return (float) $s;
    }

    private function floatDiffers(float $a, float $b): bool
    {
        return abs($a - $b) > 0.000001;
    }

    private function roundMoney(float $v): float
    {
        return round($v, 6);
    }

    /**
     * Total line shipment weight (kg) for the invoiced tier: wps[tier] = (unit weight × qty) / 1000.
     * Same rules as PackingListOrdersByMonthController::shipmentWeightsFromInvoiceDetail.
     */
    private function shipmentActualKgFromInvoiceDetail(?InvoiceDetail $inv): ?float
    {
        if (!$inv) {
            return null;
        }
        $payload = $this->queryDetailPayloadForShipmentWeight($inv);
        if (!$payload) {
            return null;
        }
        weight_calculate_single_detail($payload);
        $tier = $this->resolveInvoicedTierForShipment($inv);
        $wps = $payload->wps ?? null;
        $tierWeights = [];
        if (is_array($wps)) {
            $tierWeights = array_values($wps);
        } elseif (is_object($wps)) {
            $tierWeights = array_values((array) $wps);
        }
        $actualKg = isset($tierWeights[$tier - 1]) ? (float) $tierWeights[$tier - 1] : null;

        return $actualKg !== null ? round($actualKg, 3) : null;
    }

    private function queryDetailPayloadForShipmentWeight(?InvoiceDetail $inv): ?object
    {
        if (!$inv) {
            return null;
        }
        if (!empty($inv->json)) {
            return json_decode($inv->json);
        }
        $qd = $inv->query_detail;
        if (!$qd) {
            return null;
        }

        return json_decode(json_encode($qd));
    }

    private function resolveInvoicedTierForShipment(?InvoiceDetail $inv): int
    {
        if (!$inv) {
            return 1;
        }
        $t = (int) ($inv->selectedtier ?? 0);
        if ($t >= 1 && $t <= 3) {
            return $t;
        }
        $invoice = $inv->invoice_main;
        if ($invoice && $invoice->estimate_id && $inv->query_detail_id) {
            $estLine = UsEstimateInvoiceDetails::query()
                ->where('invoice_id', $invoice->estimate_id)
                ->where('query_detail_id', $inv->query_detail_id)
                ->first();
            if ($estLine) {
                $t = (int) ($estLine->selectedtier ?? 0);
                if ($t >= 1 && $t <= 3) {
                    return $t;
                }
            }
        }

        return 1;
    }
}

