<?php

namespace App\Services;

class DiecuttemplatesNestingService
{
    private const DOMAIN = 'https://api.diecuttemplates.com';
    private const API_VERSION = '1.0';

    private const PRESS_NAME = 'PK_SM102_29X41_5_color';
    private const PRESS_MAX_HEIGHT_MM = 720.0;
    private const PRESS_MAX_WIDTH_MM = 1030.0;
    private const PRESS_MIN_HEIGHT_MM = 340.0;
    private const PRESS_MIN_WIDTH_MM = 480.0;
    private const PLATE_SETBACK_MM = 19.05;

    private const GRIPPER_MARGIN_MM = 19.05;
    private const MARK_MARGIN_TOP_MM = 10.0;
    private const MARK_MARGIN_SIDE_MM = 5.0;
    private const MARK_MARGIN_BOTTOM_MM = 0.0;

    public function nestBestLayout(string $dielineId, int $quantity, int $noOfDesign = 1, array $skus = [], int $plates = 4): array
    {
        $orientations = $this->pressSheetOrientations();

        $ranked = [];
        $errors = [];

        foreach ($orientations as $orientation) {
            $result = $this->rankOrientation($dielineId, $orientation);
            if (!empty($result['error'])) {
                $errors[] = $orientation['label'] . ': ' . $result['error'];
                continue;
            }
            foreach ($result['ranked'] as $row) {
                $ranked[] = $row;
            }
        }

        usort($ranked, function ($a, $b) {
            if ($a['ups'] !== $b['ups']) {
                return $b['ups'] <=> $a['ups'];
            }
            $aOver = ((float) $a['efficiency']) > 100.01 ? 1 : 0;
            $bOver = ((float) $b['efficiency']) > 100.01 ? 1 : 0;
            if ($aOver !== $bOver) {
                return $aOver <=> $bOver;
            }
            return $b['efficiency'] <=> $a['efficiency'];
        });

        $best = $ranked[0] ?? null;
        if (!$best || $best['ups'] < 1) {
            return [
                'success' => false,
                'message' => $errors
                    ? implode(' | ', $errors)
                    : 'No Die Cut Templates nesting fit this dieline on ' . self::PRESS_NAME . ' sheet.',
                'candidates' => $ranked,
            ];
        }

        $fitted = $this->createFittingNesting($dielineId, $ranked);
        if (empty($fitted['success'])) {
            return [
                'success' => false,
                'message' => $fitted['message'] ?? 'Die Cut Templates nesting overflowed the PK SM102 sheet.',
                'candidates' => array_slice($ranked, 0, 10),
            ];
        }

        $best = $fitted['candidate'];
        $nesting = $fitted['nesting'];
        $ranked = $this->putSelectedFirst($ranked, $best);

        return $this->assembleLayoutResult($dielineId, $best, $nesting, $ranked, $quantity, $noOfDesign, $skus, $plates);
    }

    public function assembleFromCache(array $cached, int $quantity, int $noOfDesign = 1, array $skus = [], int $plates = 4): array
    {
        $best = $cached['candidate'] ?? [];
        $nesting = $cached['nesting'] ?? [];
        $ranked = $cached['ranked'] ?? [];
        $dielineId = (string) ($cached['dieline_id'] ?? '');
        if (empty($best['template_id']) || $nesting === []) {
            return [
                'success' => false,
                'message' => 'Cached Die Cut Templates nesting is incomplete.',
            ];
        }

        $result = $this->assembleLayoutResult($dielineId, $best, $nesting, $ranked, $quantity, $noOfDesign, $skus, $plates);
        $result['cached'] = true;
        return $result;
    }

    private function assembleLayoutResult(
        string $dielineId,
        array $best,
        array $nesting,
        array $ranked,
        int $quantity,
        int $noOfDesign,
        array $skus,
        int $plates
    ): array {
        $lineLengths = $this->parseLineLengths($nesting['sum_of_line_lengths'] ?? []);
        $ups = max(1, (int) $best['ups']);
        $noOfDesign = max(1, $noOfDesign);

        if (empty($skus)) {
            $qtyPerDesign = max(1, (int) floor($quantity / $noOfDesign));
            $skus = [];
            for ($i = 0; $i < $noOfDesign; $i++) {
                $skus[] = [
                    'sku_name' => 'DESIGN_' . ($i + 1),
                    'qty' => $qtyPerDesign,
                ];
            }
        }

        $skuChunks = array_chunk($skus, $ups);
        $layouts = [];
        foreach ($skuChunks as $chunkIndex => $chunk) {
            $layouts[] = $this->buildFormLayout(
                $best,
                $lineLengths,
                $ups,
                $chunk,
                $chunkIndex + 1,
                $plates
            );
        }

        return [
            'success' => true,
            'message' => 'Die Cut Templates IMP nesting ready.',
            'used_as_imp' => true,
            'dieline_id' => $dielineId,
            'template_id' => $best['template_id'],
            'num_x' => $best['num_x'],
            'num_y' => $best['num_y'],
            'ups' => $ups,
            'no_of_design' => count($skus),
            'form_count' => count($layouts),
            'efficiency' => $best['efficiency'],
            'sheet' => [
                'unit' => 'mm',
                'width' => $best['sheet_width'],
                'height' => $best['sheet_height'],
                'label' => $best['sheet_label'],
            ],
            'preview_url' => $nesting['url'] ?? $best['preview_url'],
            'download_url' => $nesting['url'] ?? null,
            'nesting_overflow' => false,
            'cached' => false,
            'candidates' => array_slice($ranked, 0, 10),
            'layout' => $layouts[0] ?? null,
            'xml_details' => [
                'plan_name' => 'Die Cut Templates Nesting',
                'layouts' => $layouts,
                'layout_count' => count($layouts),
            ],
        ];
    }

    private function pressSheetOrientations(): array
    {
        $candidates = [
            [
                'label' => self::PRESS_NAME . ' 1030 x 720 mm',
                'width' => self::PRESS_MAX_WIDTH_MM,
                'height' => self::PRESS_MAX_HEIGHT_MM,
            ],
            [
                'label' => self::PRESS_NAME . ' 720 x 1030 mm',
                'width' => self::PRESS_MAX_HEIGHT_MM,
                'height' => self::PRESS_MAX_WIDTH_MM,
            ],
        ];

        $valid = [];
        foreach ($candidates as $orientation) {
            $w = (float) $orientation['width'];
            $h = (float) $orientation['height'];
            if (
                $w >= self::PRESS_MIN_WIDTH_MM && $w <= self::PRESS_MAX_WIDTH_MM
                && $h >= self::PRESS_MIN_HEIGHT_MM && $h <= self::PRESS_MAX_HEIGHT_MM
            ) {
                $valid[] = $orientation;
            }
        }

        return $valid ?: [[
            'label' => self::PRESS_NAME . ' 1030 x 720 mm',
            'width' => self::PRESS_MAX_WIDTH_MM,
            'height' => self::PRESS_MAX_HEIGHT_MM,
        ]];
    }

    private function sheetMarginVariables(): array
    {
        $margins = [
            'sheet_margin_top' => self::GRIPPER_MARGIN_MM + self::MARK_MARGIN_TOP_MM,
            'sheet_margin_side' => self::MARK_MARGIN_SIDE_MM,
        ];
        if (self::MARK_MARGIN_BOTTOM_MM > 0) {
            $margins['sheet_margin_bottom'] = self::MARK_MARGIN_BOTTOM_MM;
        }

        return $margins;
    }

    private function putSelectedFirst(array $ranked, array $best): array
    {
        $selected = [];
        $rest = [];
        foreach ($ranked as $row) {
            if (($row['template_id'] ?? '') === ($best['template_id'] ?? '')) {
                $row['num_x'] = $best['num_x'];
                $row['num_y'] = $best['num_y'];
                $row['ups'] = $best['ups'];
                $row['selected'] = true;
                $selected[] = $row;
            } else {
                $rest[] = $row;
            }
        }

        return array_merge($selected, $rest);
    }

    private function createFittingNesting(string $dielineId, array $ranked): array
    {
        $lastError = null;
        foreach ($ranked as $candidate) {
            $numX = max(1, (int) $candidate['num_x']);
            $numY = max(1, (int) $candidate['num_y']);

            while ($numX >= 1 && $numY >= 1) {
                $nesting = $this->requestNesting($dielineId, $candidate, $numX, $numY);
                $body = $nesting['nesting'] ?? [];
                if ($body === []) {
                    if (!empty($nesting['error'])) {
                        $lastError = $nesting['error'];
                    }
                } elseif (!$this->nestingOverflows($body)) {
                    $picked = $candidate;
                    $picked['num_x'] = $numX;
                    $picked['num_y'] = $numY;
                    $picked['ups'] = $numX * $numY;
                    return [
                        'success' => true,
                        'candidate' => $picked,
                        'nesting' => $body,
                    ];
                }

                if ($numX >= $numY && $numX > 1) {
                    $numX--;
                } elseif ($numY > 1) {
                    $numY--;
                } else {
                    break;
                }
            }
        }

        return [
            'success' => false,
            'message' => $lastError ?: 'Die Cut Templates layout was overflowing the sheet. Could not fit a nesting inside PK SM102 max sheet 1030 x 720 mm.',
        ];
    }

    private function requestNesting(string $dielineId, array $candidate, ?int $numX, ?int $numY): array
    {
        $variables = array_merge(
            [
                'unit' => 'mm',
                'sheet_width' => $candidate['sheet_width'],
                'sheet_height' => $candidate['sheet_height'],
            ],
            $this->sheetMarginVariables()
        );
        if ($numX !== null && $numY !== null) {
            $variables['num_x'] = $numX;
            $variables['num_y'] = $numY;
        }

        $payload = $this->postJson(
            self::DOMAIN . '/dielines/' . rawurlencode($dielineId) . '/nestings/' . rawurlencode($candidate['template_id']),
            [
                'format' => 'svg',
                'variables' => $variables,
            ]
        );
        if ($payload['ok'] && is_array($payload['body']['nesting'] ?? null)) {
            return [
                'nesting' => $payload['body']['nesting'],
                'error' => null,
            ];
        }

        return [
            'nesting' => [],
            'error' => 'Template ' . $candidate['template_id'] . ': '
                . ($payload['message'] ?: ('HTTP ' . ($payload['http'] ?? 0))),
        ];
    }

    private function rankOrientation(string $dielineId, array $orientation): array
    {
        $sheetVars = array_merge(
            [
                'unit' => 'mm',
                'sheet_width' => $orientation['width'],
                'sheet_height' => $orientation['height'],
            ],
            $this->sheetMarginVariables()
        );

        $efficiencyPayload = $this->postJson(
            self::DOMAIN . '/dielines/' . rawurlencode($dielineId) . '/nesting-template-efficiencies',
            ['variables' => $sheetVars]
        );

        if (!$efficiencyPayload['ok']) {
            return [
                'error' => $efficiencyPayload['message'] ?: 'Efficiency request failed.',
                'ranked' => [],
            ];
        }

        $list = $efficiencyPayload['body']['nesting_template_efficiencies'] ?? [];
        $efficiencies = is_array($list['efficiencies'] ?? null) ? $list['efficiencies'] : [];
        $templates = is_array($list['nesting_templates'] ?? null) ? $list['nesting_templates'] : [];
        $templatesById = [];
        foreach ($templates as $template) {
            if (!empty($template['id'])) {
                $templatesById[$template['id']] = $template;
            }
        }

        $ranked = [];
        foreach ($efficiencies as $templateId => $row) {
            if (!is_array($row)) {
                continue;
            }
            $numX = max(1, (int) ($row['num_x'] ?? 1));
            $numY = max(1, (int) ($row['num_y'] ?? 1));
            $ups = $numX * $numY;
            $ranked[] = [
                'template_id' => (string) $templateId,
                'num_x' => $numX,
                'num_y' => $numY,
                'ups' => $ups,
                'efficiency' => (float) ($row['efficiency']['value'] ?? 0),
                'preview_url' => $templatesById[$templateId]['images'][0]['url'] ?? null,
                'sheet_label' => $orientation['label'],
                'sheet_width' => $orientation['width'],
                'sheet_height' => $orientation['height'],
            ];
        }

        foreach ($templatesById as $templateId => $template) {
            $already = false;
            foreach ($ranked as $row) {
                if ($row['template_id'] === (string) $templateId) {
                    $already = true;
                    break;
                }
            }
            if ($already) {
                continue;
            }
            $ranked[] = [
                'template_id' => (string) $templateId,
                'num_x' => 1,
                'num_y' => 1,
                'ups' => 1,
                'efficiency' => 0.0,
                'preview_url' => $template['images'][0]['url'] ?? null,
                'sheet_label' => $orientation['label'],
                'sheet_width' => $orientation['width'],
                'sheet_height' => $orientation['height'],
            ];
        }

        return ['ranked' => $ranked];
    }

    private function nestingOverflows(array $nesting): bool
    {
        $flag = $nesting['nesting_overflow'] ?? false;
        if (is_string($flag)) {
            return in_array(strtolower($flag), ['1', 'true', 'yes'], true);
        }

        return !empty($flag);
    }

    private function nestingFitsSheet(array $nesting): bool
    {
        return $nesting !== [] && !$this->nestingOverflows($nesting);
    }

    private function buildFormLayout(array $best, array $lineLengths, int $sheetUps, array $skus, int $formIndex, int $plates = 4): array
    {
        $designCount = max(1, count($skus));
        $upsShares = $this->splitInteger($sheetUps, $designCount);
        $maxNeededCopies = 1;
        $placedObjects = [];
        $numX = max(1, (int) ($best['num_x'] ?? 1));
        $numY = max(1, (int) ($best['num_y'] ?? 1));

        foreach ($skus as $index => $sku) {
            $designUps = max(1, (int) ($upsShares[$index] ?? 1));
            $designQty = max(1, (int) ($sku['qty'] ?? 0));
            $designCopies = (int) ceil($designQty / $designUps);
            $maxNeededCopies = max($maxNeededCopies, $designCopies);
            $placedObjects[] = [
                'component_name' => $sku['sku_name'] ?? ('Design ' . $index),
                'order_no' => '1',
                'ups' => $designUps,
                'area_usage' => (string) $this->sheetUsagePercent($best['efficiency'] ?? 0),
                'required_copies' => (string) $designQty,
                'produced_copies' => (string) ($designCopies * $designUps),
                'width' => '',
                'height' => '',
            ];
        }

        $runningSheets = $maxNeededCopies;

        return [
            'index' => (string) $formIndex,
            'cut_sheet_size' => $best['sheet_width'] . ' ' . $best['sheet_height'],
            'cut_sheet_width' => (string) $best['sheet_width'],
            'cut_sheet_height' => (string) $best['sheet_height'],
            'mill_sheet_size' => $best['sheet_label'],
            'copies' => (string) $runningSheets,
            'wastage_copies' => '0',
            'running_sheets' => $runningSheets,
            'sheet_usage' => (string) $this->sheetUsagePercent($best['efficiency'] ?? 0),
            'workstyle' => 'Die Cut Templates',
            'press_name' => 'DCT Form ' . $formIndex . ' ' . $best['sheet_label'],
            'grade' => '',
            'weight' => '',
            'gripper_margin' => (string) self::GRIPPER_MARGIN_MM,
            'cutting_length' => (string) ((float) ($lineLengths['Cut'] ?? 0) + ($formIndex * 0.01)),
            'creasing_length' => (string) ($lineLengths['Crease'] ?? 0),
            'perforation_length' => (string) ($lineLengths['Perforation'] ?? 0),
            'total_stations' => (string) $sheetUps,
            'cost' => '',
            'total_ups' => $sheetUps,
            'nest_ups' => $sheetUps,
            'num_x' => $numX,
            'num_y' => $numY,
            'placed_objects' => $placedObjects,
            'operations' => [],
        ];
    }

    private function sheetUsagePercent($efficiency): float
    {
        $usage = (float) $efficiency;
        if ($usage > 0 && $usage <= 1) {
            $usage *= 100;
        }

        return $usage;
    }

    private function splitInteger(int $total, int $parts): array
    {
        $parts = max(1, $parts);
        $base = (int) floor($total / $parts);
        $remainder = $total % $parts;
        $shares = [];
        for ($i = 0; $i < $parts; $i++) {
            $shares[] = $base + ($i < $remainder ? 1 : 0);
        }
        return $shares;
    }

    private function parseLineLengths($rows): array
    {
        $out = [];
        if (!is_array($rows)) {
            return $out;
        }
        foreach ($rows as $row) {
            $name = (string) ($row['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $out[$name] = (float) ($row['value'] ?? 0);
        }
        return $out;
    }

    private function postJson(string $url, array $payload): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Dielines-Api-Version: ' . self::API_VERSION,
                'Authorization: Bearer ' . config('sensitive.diecuttemplates.auth_token'),
            ],
            CURLOPT_TIMEOUT => 300,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_ENCODING => '',
        ]);
        $raw = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        $body = is_string($raw) ? json_decode($raw, true) : null;
        $ok = $raw !== false && $http >= 200 && $http < 300 && is_array($body);

        $message = null;
        if (!$ok) {
            $message = $error
                ?: ($body['errors'][0]['message'] ?? ($body['message'] ?? ('HTTP ' . $http)));
        }

        return [
            'ok' => $ok,
            'http' => $http,
            'body' => is_array($body) ? $body : ['raw' => $raw],
            'message' => $message,
        ];
    }
}
