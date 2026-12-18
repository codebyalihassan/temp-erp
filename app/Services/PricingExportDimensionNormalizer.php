<?php

namespace App\Services;

/**
 * Normalize ERP quote/order dimension JSON into canonical Sale AI CSV columns.
 * Maps by dimension name/alias, never by array position alone.
 */
class PricingExportDimensionNormalizer
{
    public const CANONICAL = ['length', 'width', 'height', 'gusset', 'diameter'];

    /**
     * @param  mixed  $names   JSON string, array, or object of dimension labels
     * @param  mixed  $values  JSON string, array, or object of dimension values
     * @return array{
     *   length: string,
     *   width: string,
     *   height: string,
     *   gusset: string,
     *   diameter: string,
     *   has_length: int,
     *   has_width: int,
     *   has_height: int,
     *   has_gusset: int,
     *   has_diameter: int,
     *   dimension_name: string,
     *   dimension: string,
     *   stats: array{
     *     unknown_names: string[],
     *     mismatch: bool,
     *     invalid_values: int,
     *     duplicate_canonical: string[],
     *     has_any_valid: bool
     *   }
     * }
     */
    public function normalize($names, $values): array
    {
        $rawNamesJson = $this->preserveRaw($names);
        $rawValuesJson = $this->preserveRaw($values);
        $nameList = $this->toList($names);
        $valueList = $this->toList($values);

        $out = [];
        foreach (self::CANONICAL as $key) {
            $out[$key] = '';
            $out['has_' . $key] = 0;
        }

        $unknownNames = [];
        $duplicateCanonical = [];
        $invalidValues = 0;
        $assigned = [];

        $mismatch = count($nameList) !== count($valueList);

        $pairCount = max(count($nameList), count($valueList));
        for ($i = 0; $i < $pairCount; $i++) {
            $rawName = array_key_exists($i, $nameList) ? $nameList[$i] : null;
            $rawValue = array_key_exists($i, $valueList) ? $valueList[$i] : null;

            if ($rawName === null || trim((string) $rawName) === '') {
                // Value without a name — cannot map safely.
                if ($rawValue !== null && trim((string) $rawValue) !== '') {
                    $invalidValues++;
                }
                continue;
            }

            $canonical = $this->canonicalName($rawName);
            if ($canonical === '') {
                $unknownNames[] = trim((string) $rawName);
                continue;
            }

            if (isset($assigned[$canonical])) {
                $duplicateCanonical[] = $canonical;
                continue;
            }

            $parsed = $this->parseNumeric($rawValue);
            if ($parsed === null) {
                // Blank / missing → leave empty, has_*=0. Non-blank invalid → flag.
                if ($rawValue !== null && trim((string) $rawValue) !== '') {
                    $invalidValues++;
                }
                continue;
            }

            $out[$canonical] = $parsed;
            $out['has_' . $canonical] = 1;
            $assigned[$canonical] = true;
        }

        $hasAnyValid = false;
        foreach (self::CANONICAL as $key) {
            if ($out['has_' . $key] === 1) {
                $hasAnyValid = true;
                break;
            }
        }

        return array_merge($out, [
            'dimension_name' => $rawNamesJson !== '' ? $rawNamesJson : $this->rawJson($nameList),
            'dimension' => $rawValuesJson !== '' ? $rawValuesJson : $this->rawJson($valueList),
            'stats' => [
                'unknown_names' => array_values(array_unique($unknownNames)),
                'mismatch' => $mismatch,
                'invalid_values' => $invalidValues,
                'duplicate_canonical' => array_values(array_unique($duplicateCanonical)),
                'has_any_valid' => $hasAnyValid,
            ],
        ]);
    }

    private function preserveRaw($input): string
    {
        if (is_string($input)) {
            return trim($input);
        }
        if (is_array($input) || is_object($input)) {
            return (string) json_encode(is_array($input) ? array_values($input) : $input, JSON_UNESCAPED_UNICODE);
        }

        return '';
    }

    public function emptyStats(): array
    {
        return [
            'total_rows' => 0,
            'rows_with_dimensions' => 0,
            'rows_without_dimensions' => 0,
            'valid_counts' => array_fill_keys(self::CANONICAL, 0),
            'missing_counts' => array_fill_keys(self::CANONICAL, 0),
            'unknown_name_counts' => [],
            'mismatch_count' => 0,
            'invalid_numeric_count' => 0,
            'duplicate_canonical_count' => 0,
        ];
    }

    public function accumulateStats(array &$stats, array $normalized): void
    {
        $stats['total_rows']++;
        if (!empty($normalized['stats']['has_any_valid'])) {
            $stats['rows_with_dimensions']++;
        } else {
            $stats['rows_without_dimensions']++;
        }

        foreach (self::CANONICAL as $key) {
            if ((int) ($normalized['has_' . $key] ?? 0) === 1) {
                $stats['valid_counts'][$key]++;
            } else {
                $stats['missing_counts'][$key]++;
            }
        }

        foreach ($normalized['stats']['unknown_names'] as $name) {
            $stats['unknown_name_counts'][$name] = ($stats['unknown_name_counts'][$name] ?? 0) + 1;
        }

        if (!empty($normalized['stats']['mismatch'])) {
            $stats['mismatch_count']++;
        }
        $stats['invalid_numeric_count'] += (int) ($normalized['stats']['invalid_values'] ?? 0);
        if (!empty($normalized['stats']['duplicate_canonical'])) {
            $stats['duplicate_canonical_count']++;
        }
    }

    public function canonicalName($dim): string
    {
        if (function_exists('getDimensionFullName')) {
            $mapped = getDimensionFullName($dim);
            if ($mapped !== '') {
                return $mapped;
            }
        }

        $dim = strtolower(trim((string) $dim));
        $aliases = [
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

        return $aliases[$dim] ?? '';
    }

    /**
     * @return string|null  Canonical numeric string, or null if absent/invalid.
     *                      Preserves explicit zero as "0".
     */
    public function parseNumeric($value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '' || strcasecmp($value, 'null') === 0) {
                return null;
            }
        }
        if (is_bool($value) || is_array($value) || is_object($value)) {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }

        // Preserve integer-looking zeros and values without inventing precision.
        $asString = trim((string) $value);
        if (is_float($value + 0) && strpos($asString, '.') === false && strpos($asString, 'e') === false && strpos($asString, 'E') === false) {
            // numeric string like "8" stays "8"; floats like 8.5 stay as given
        }

        return $asString;
    }

    private function toList($input): array
    {
        if (is_array($input)) {
            return array_values($input);
        }
        if (is_object($input)) {
            return array_values((array) $input);
        }
        if ($input === null || $input === '') {
            return [];
        }
        $decoded = json_decode((string) $input, true);
        if (is_array($decoded)) {
            return array_values($decoded);
        }

        return [];
    }

    private function rawJson(array $list): string
    {
        if ($list === []) {
            return '';
        }

        return json_encode(array_values($list), JSON_UNESCAPED_UNICODE);
    }
}
