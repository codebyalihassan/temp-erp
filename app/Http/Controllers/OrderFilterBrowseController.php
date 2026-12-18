<?php

namespace App\Http\Controllers;

use App\FinishingOption;
use App\Models\FileType;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use App\Models\UsOrderMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderFilterBrowseController extends Controller
{
    private const FINAL_STATUS_LABELS = [
        0 => 'In Production',
        1 => 'Packing List Created',
        2 => 'In Transit',
        3 => 'Delivered',
        4 => 'Partial Delivered',
    ];

    private const SIZE_TYPE_ALIASES = [
        'w' => ['w', 'width'],
        'width' => ['w', 'width'],
        'h' => ['h', 'height'],
        'height' => ['h', 'height'],
        'l' => ['l', 'length'],
        'length' => ['l', 'length'],
        'g' => ['g', 'gusset', 'guzzet'],
        'gusset' => ['g', 'gusset', 'guzzet'],
        'guzzet' => ['g', 'gusset', 'guzzet'],
        'd' => ['d', 'dia', 'diameter'],
        'dia' => ['d', 'dia', 'diameter'],
        'diameter' => ['d', 'dia', 'diameter'],
        'depth' => ['depth'],
        'thickness' => ['thickness'],
    ];

    public function browse()
    {
        $categories = FileType::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $defaultSizeTypes = [
            'length',
            'width',
            'height',
            'gusset',
            'diameter',
            'depth',
            'thickness',
        ];

        return view('vendor.voyager.order-filter-browse.browse', compact('categories', 'defaultSizeTypes'));
    }

    public function options(Request $request)
    {
        try {
            $categoryId = (int) $request->input('category_id');
            if ($categoryId <= 0) {
                return response()->json([
                    'success' => true,
                    'products' => [],
                    'materials' => [],
                    'finishes' => [],
                    'microns' => [],
                    'size_types' => [],
                ]);
            }

            $products = UsCustomerOrderImg::query()
                ->where('status', 1)
                ->where('type', $categoryId)
                ->orderBy('img_name')
                ->get(['id', 'img_name', 'dimension_name'])
                ->map(function ($product) {
                    return [
                        'id' => $product->id,
                        'name' => $product->img_name,
                        'dimension_name' => $this->decodeList($product->dimension_name),
                    ];
                })
                ->values();

            $materials = UsOrderMaterial::query()
                ->where('active', 1)
                ->where('type', $categoryId)
                ->orderBy('product_name')
                ->get(['id', 'product_name'])
                ->map(function ($material) {
                    return [
                        'id' => $material->id,
                        'name' => $material->product_name,
                    ];
                })
                ->values();

            $finishes = FinishingOption::query()
                ->where('file_type', $categoryId)
                ->whereNull('p_finish_id')
                ->orderBy('order_no')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(function ($finish) {
                    return [
                        'id' => $finish->id,
                        'name' => $finish->name,
                    ];
                })
                ->values();

            $microns = collect(thicknessMicrons())
                ->map(function ($micron) {
                    return (string) $micron;
                })
                ->values();

            $sizeTypes = $products
                ->pluck('dimension_name')
                ->flatten()
                ->map(function ($name) {
                    return $this->canonicalizeSizeTypeLabel($name);
                })
                ->filter()
                ->unique()
                ->sort()
                ->values();

            return response()->json([
                'success' => true,
                'products' => $products,
                'materials' => $materials,
                'finishes' => $finishes,
                'microns' => $microns,
                'size_types' => $sizeTypes,
            ]);
        } catch (\Throwable $e) {
            \Log::error('OrderFilterBrowse options error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load options: ' . $e->getMessage(),
                'products' => [],
                'materials' => [],
                'finishes' => [],
                'microns' => [],
                'size_types' => [],
            ], 500);
        }
    }

    public function data(Request $request)
    {
        try {
            $categoryId = (int) $request->input('category_id');
            if ($categoryId <= 0) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                    'message' => 'Select a category to search orders.',
                ]);
            }

            $productIds = $this->toIntArray($request->input('product_ids', []));
            $materialIds = $this->toIntArray($request->input('material_ids', []));
            $finishIds = $this->toIntArray($request->input('finish_ids', []));
            $microns = $this->toStringArray($request->input('microns', []));
            $sizes = $this->normalizeSizes($request->input('sizes', []));

            $query = UsCustomerOrder::query()
                ->with([
                    'customer:id,name,company_name',
                    'sale_represent:id,name',
                    'usOrderImg:id,img_name,dimension_name,type',
                    'detail.material:id,product_name',
                    'order_takingDetail.material:id,product_name',
                ])
                ->where(function ($q) use ($categoryId) {
                    $q->whereHas('usOrderImg', function ($img) use ($categoryId) {
                        $img->where('type', $categoryId);
                    });

                    if (\Illuminate\Support\Facades\Schema::hasColumn('us_customer_order_details', 'detail_type')) {
                        $q->orWhereHas('detail', function ($detail) use ($categoryId) {
                            $detail->where('detail_type', $categoryId);
                        });
                    }
                });

            if (!empty($productIds)) {
                $query->whereIn('image', $productIds);
            }

            if (!empty($materialIds)) {
                $query->where(function ($q) use ($materialIds) {
                    $q->whereHas('detail', function ($detail) use ($materialIds) {
                        $detail->whereIn('board_id', $materialIds);
                    })->orWhereHas('order_takingDetail', function ($detail) use ($materialIds) {
                        $detail->whereIn('board_id', $materialIds);
                    });
                });
            }

            if (!empty($microns) && \Illuminate\Support\Facades\Schema::hasColumn('us_customer_order', 'thickness_micro')) {
                $query->whereIn('thickness_micro', $microns);
            }

            if (!empty($finishIds)) {
                $query->whereExists(function ($exists) use ($finishIds) {
                    $exists->select(DB::raw(1))
                        ->from('us_customer_order_finishs')
                        ->whereColumn('us_customer_order_finishs.order_id', 'us_customer_order.id')
                        ->whereIn('us_customer_order_finishs.finish_id', $finishIds);
                });
            }

            if (!empty($sizes)) {
                foreach ($sizes as $size) {
                    $this->applySizeFilter($query, $size['type'], $size['value']);
                }
            }

            $orders = $query->orderByDesc('id')->limit(500)->get();

            $orderIds = $orders->pluck('id')->all();
            $finishesByOrder = [];
            if (!empty($orderIds)) {
                $finishRows = DB::table('us_customer_order_finishs as of')
                    ->leftJoin('finishing_options as fo', 'fo.id', '=', 'of.finish_id')
                    ->whereIn('of.order_id', $orderIds)
                    ->get(['of.order_id', 'of.finish_id', 'fo.name']);

                foreach ($finishRows as $row) {
                    $oid = (int) $row->order_id;
                    if (!isset($finishesByOrder[$oid])) {
                        $finishesByOrder[$oid] = ['ids' => [], 'names' => []];
                    }
                    $finishesByOrder[$oid]['ids'][] = (int) $row->finish_id;
                    if ($row->name) {
                        $finishesByOrder[$oid]['names'][] = $row->name;
                    }
                }
            }

            $rows = [];
            foreach ($orders as $order) {
                $detail = $order->detail;
                $takingDetail = $order->order_takingDetail->first();

                $productId = (int) $order->image;
                if (!empty($productIds) && !in_array($productId, $productIds, true)) {
                    continue;
                }

                $materialId = (int) (optional($detail)->board_id ?: optional($takingDetail)->board_id);
                if (!empty($materialIds) && !in_array($materialId, $materialIds, true)) {
                    continue;
                }

                $micron = $order->thickness_micro;
                if (!empty($microns) && !in_array((string) $micron, $microns, true)) {
                    continue;
                }

                $orderFinishIds = $finishesByOrder[(int) $order->id]['ids'] ?? [];
                $finishNames = $finishesByOrder[(int) $order->id]['names'] ?? [];

                if (!empty($finishIds) && empty(array_intersect($finishIds, $orderFinishIds))) {
                    continue;
                }

                if (!empty($sizes) && !$this->orderMatchesSizes($order, $sizes)) {
                    continue;
                }

                $dimensionNames = $this->decodeList(optional($order->usOrderImg)->dimension_name);
                $dimensionValues = $this->decodeList($order->dimension);
                $dimensionText = [];
                foreach ($dimensionNames as $i => $name) {
                    $dimensionText[] = strtoupper((string) $name) . ': ' . ($dimensionValues[$i] ?? '-');
                }

                $materialName = optional(optional($detail)->material)->product_name
                    ?: optional(optional($takingDetail)->material)->product_name;

                $jobName = optional($detail)->job_name
                    ?: optional($takingDetail)->job_name;

                $finalStatus = (int) $order->final_status;
                $rows[] = [
                    'order_id' => $order->id,
                    'order_ref' => $order->order_ref,
                    'detail_id' => optional($detail)->id ?: optional($takingDetail)->id,
                    'job_name' => $jobName,
                    'customer' => optional($order->customer)->company_name ?: optional($order->customer)->name,
                    'sale_rep' => optional($order->sale_represent)->name,
                    'product' => optional($order->usOrderImg)->img_name,
                    'material' => $materialName,
                    'micron' => $micron,
                    'dimension' => implode(' | ', $dimensionText) ?: (string) ($order->dimension_view ?: ''),
                    'finishes' => implode(', ', array_values(array_unique($finishNames))),
                    'status_order' => $finalStatus,
                    'status' => self::FINAL_STATUS_LABELS[$finalStatus] ?? ((string) ($order->final_status_name ?: 'Unknown')),
                    'created_at' => optional($order->created_at)->format('Y-m-d H:i'),
                    'view_url' => url('admin/us-customer-orders/' . $order->id),
                ];
            }

            return response()->json([
                'success' => true,
                'total' => count($rows),
                'data' => $rows,
            ]);
        } catch (\Throwable $e) {
            \Log::error('OrderFilterBrowse data error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load orders: ' . $e->getMessage(),
                'data' => [],
            ], 500);
        }
    }

    private function applySizeFilter($query, string $type, string $value): void
    {
        $aliases = $this->aliasesForSizeType($type);
        $value = trim($value);

        $query->where(function ($outer) use ($aliases, $value) {
            foreach ($aliases as $alias) {
                $outer->orWhere(function ($inner) use ($alias, $value) {
                    $inner->whereHas('usOrderImg', function ($productQuery) use ($alias) {
                        $productQuery->where(function ($nameQuery) use ($alias) {
                            $nameQuery->where('dimension_name', 'like', '%"' . $alias . '"%')
                                ->orWhere('dimension_name', 'like', '%"' . strtoupper($alias) . '"%')
                                ->orWhere('dimension_name', 'like', '%"' . ucfirst($alias) . '"%');
                        });
                    })->where(function ($dimQuery) use ($value) {
                        $dimQuery->where('dimension', 'like', '%"' . $value . '"%')
                            ->orWhere('dimension', 'like', '%,' . $value . ',%')
                            ->orWhere('dimension', 'like', '[' . $value . ',%')
                            ->orWhere('dimension', 'like', '%,' . $value . ']')
                            ->orWhere('dimension', 'like', '[' . $value . ']');
                    });
                });
            }
        });
    }

    private function orderMatchesSizes(UsCustomerOrder $order, array $sizes): bool
    {
        $dimensionNames = array_map(function ($name) {
            return strtolower(trim((string) $name));
        }, $this->decodeList(optional($order->usOrderImg)->dimension_name));

        $dimensionValues = $this->decodeList($order->dimension);

        foreach ($sizes as $size) {
            $aliases = $this->aliasesForSizeType($size['type']);
            $matched = false;
            foreach ($dimensionNames as $index => $name) {
                if (!in_array($name, $aliases, true)) {
                    continue;
                }
                $actual = isset($dimensionValues[$index]) ? trim((string) $dimensionValues[$index]) : null;
                if ($actual !== null && $this->valuesEqual($actual, $size['value'])) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                return false;
            }
        }

        return true;
    }

    private function aliasesForSizeType(string $type): array
    {
        $key = $this->canonicalizeSizeTypeLabel($type) ?: strtolower(trim($type));
        if (isset(self::SIZE_TYPE_ALIASES[$key])) {
            return self::SIZE_TYPE_ALIASES[$key];
        }

        return [$key];
    }

    private function canonicalizeSizeTypeLabel($type): ?string
    {
        $key = strtolower(trim((string) $type));
        if ($key === '') {
            return null;
        }

        $map = [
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
            'depth' => 'depth',
            'thickness' => 'thickness',
        ];

        return $map[$key] ?? $key;
    }

    private function valuesEqual(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }
        if (is_numeric($a) && is_numeric($b)) {
            return abs((float) $a - (float) $b) < 0.0001;
        }

        return strcasecmp($a, $b) === 0;
    }

    private function normalizeSizes($sizes): array
    {
        if (!is_array($sizes)) {
            return [];
        }

        $normalized = [];
        foreach ($sizes as $size) {
            if (!is_array($size)) {
                continue;
            }
            $type = strtolower(trim((string) ($size['type'] ?? '')));
            $value = trim((string) ($size['value'] ?? ''));
            if ($type === '' || $value === '') {
                continue;
            }
            $normalized[] = [
                'type' => $type,
                'value' => $value,
            ];
        }

        return $normalized;
    }

    private function toIntArray($value): array
    {
        if (!is_array($value)) {
            $value = $value === null || $value === '' ? [] : [$value];
        }

        return array_values(array_unique(array_filter(array_map('intval', $value), function ($id) {
            return $id > 0;
        })));
    }

    private function toStringArray($value): array
    {
        if (!is_array($value)) {
            $value = $value === null || $value === '' ? [] : [$value];
        }

        return array_values(array_unique(array_filter(array_map(function ($item) {
            return trim((string) $item);
        }, $value), function ($item) {
            return $item !== '';
        })));
    }

    private function decodeList($value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        if (!is_string($value) || $value === '') {
            return [];
        }
        $decoded = json_decode($value, true);

        return is_array($decoded) ? array_values($decoded) : [];
    }
}
