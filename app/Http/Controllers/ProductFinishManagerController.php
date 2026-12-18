<?php

namespace App\Http\Controllers;

use App\FinishingOption;
use App\Models\FileType;
use App\Models\UsCustomerOrderImg;
use App\UsCustomerOrderImgFinishingOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProductFinishManagerController extends Controller
{
    public function index()
    {
        $categories = FileType::orderBy('name')->get(['id', 'name']);

        return view('vendor.voyager.product-finish-manager.index', compact('categories'));
    }

    public function categoryData(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'category_id' => 'required|exists:file_types,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            $categoryId = (int) $request->category_id;

            $products = UsCustomerOrderImg::where('type', $categoryId)
                ->where('status', 1)
                ->select('id', 'img_name', 'name')
                ->orderBy('img_name')
                ->get();

            $finishesByAttribute = $this->getFinishesGroupedByAttribute($categoryId);
            $allFinishIds = $this->flattenFinishIds($finishesByAttribute);

            $pivotRows = UsCustomerOrderImgFinishingOption::whereIn(
                'us_customer_order_img_id',
                $products->pluck('id')
            )->get(['id', 'us_customer_order_img_id', 'finishing_option_id', 'select_type']);

            $pivotByProduct = $pivotRows->groupBy('us_customer_order_img_id');

            $productsPayload = $products->map(function ($product) use ($pivotByProduct, $allFinishIds) {
                $productPivots = $pivotByProduct->get($product->id, collect());
                $hasCustomFinishes = $productPivots->isNotEmpty();
                $selectedFinishIds = $hasCustomFinishes
                    ? $productPivots->pluck('finishing_option_id')->map(fn ($id) => (int) $id)->values()->all()
                    : $allFinishIds;

                return [
                    'id'                  => $product->id,
                    'img_name'            => $product->img_name,
                    'image'               => $product->name,
                    'has_custom_finishes' => $hasCustomFinishes,
                    'selected_finish_ids' => $selectedFinishIds,
                ];
            })->values();

            return response()->json([
                'status'                => 'success',
                'products'              => $productsPayload,
                'finishes_by_attribute' => $finishesByAttribute,
                'all_finish_ids'        => $allFinishIds,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function toggleFinish(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:us_customer_order_img,id',
            'finish_id'  => 'required|exists:finishing_options,id',
            'selected'   => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $product = UsCustomerOrderImg::find($request->product_id);
        $finish = FinishingOption::find($request->finish_id);

        if ((int) $finish->file_type !== (int) $product->type) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Finish does not belong to this product category.',
            ], 422);
        }

        if ($finish->select_type === 'permanent_selected') {
            return response()->json([
                'status'  => 'error',
                'message' => 'This finish is permanently selected and cannot be changed.',
            ], 422);
        }

        $allFinishIds = FinishingOption::where('file_type', $product->type)
            ->where('status_active', 1)
            ->whereNotNull('finishing_attribute')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $permanentFinishIds = FinishingOption::where('file_type', $product->type)
            ->where('select_type', 'permanent_selected')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $currentSelected = UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $product->id)
            ->pluck('finishing_option_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($currentSelected)) {
            $currentSelected = $allFinishIds;
        }

        $finishId = (int) $request->finish_id;
        $selected = filter_var($request->selected, FILTER_VALIDATE_BOOLEAN);

        if ($selected) {
            $currentSelected[] = $finishId;
        } else {
            $currentSelected = array_values(array_filter(
                $currentSelected,
                fn ($id) => $id !== $finishId
            ));
        }

        $currentSelected = array_values(array_unique(array_merge($currentSelected, $permanentFinishIds)));
        sort($currentSelected);

        $allFinishIdsSorted = $allFinishIds;
        sort($allFinishIdsSorted);

        DB::transaction(function () use ($product, $currentSelected, $allFinishIdsSorted) {
            UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $product->id)->delete();

            if ($currentSelected !== $allFinishIdsSorted) {
                $finishSelectTypes = FinishingOption::whereIn('id', $currentSelected)
                    ->pluck('select_type', 'id');

                foreach ($currentSelected as $selectedFinishId) {
                    UsCustomerOrderImgFinishingOption::create([
                        'us_customer_order_img_id' => $product->id,
                        'finishing_option_id'        => $selectedFinishId,
                        'select_type'                => $finishSelectTypes[$selectedFinishId] ?? '',
                    ]);
                }
            }
        });

        $hasCustomFinishes = UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $product->id)->exists();
        $selectedFinishIds = $hasCustomFinishes
            ? UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $product->id)
                ->pluck('finishing_option_id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all()
            : $allFinishIds;

        return response()->json([
            'status'                => 'success',
            'message'               => $selected ? 'Finish enabled for product.' : 'Finish disabled for product.',
            'has_custom_finishes'   => $hasCustomFinishes,
            'selected_finish_ids'   => $selectedFinishIds,
        ]);
    }

    public function syncProductFinishes(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id'         => 'required|exists:us_customer_order_img,id',
            'selected_finish_ids' => 'nullable|array',
            'selected_finish_ids.*' => 'integer|exists:finishing_options,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $product = UsCustomerOrderImg::find($request->product_id);
        $allFinishIds = FinishingOption::where('file_type', $product->type)
            ->where('status_active', 1)
            ->whereNotNull('finishing_attribute')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $permanentFinishIds = FinishingOption::where('file_type', $product->type)
            ->where('select_type', 'permanent_selected')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $requestedIds = collect($request->input('selected_finish_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => in_array($id, $allFinishIds, true))
            ->merge($permanentFinishIds)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $allFinishIdsSorted = $allFinishIds;
        sort($allFinishIdsSorted);

        DB::transaction(function () use ($product, $requestedIds, $allFinishIdsSorted) {
            UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $product->id)->delete();

            if ($requestedIds !== $allFinishIdsSorted) {
                $finishSelectTypes = FinishingOption::whereIn('id', $requestedIds)
                    ->pluck('select_type', 'id');

                foreach ($requestedIds as $selectedFinishId) {
                    UsCustomerOrderImgFinishingOption::create([
                        'us_customer_order_img_id' => $product->id,
                        'finishing_option_id'        => $selectedFinishId,
                        'select_type'                => $finishSelectTypes[$selectedFinishId] ?? '',
                    ]);
                }
            }
        });

        $hasCustomFinishes = UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $product->id)->exists();
        $selectedFinishIds = $hasCustomFinishes
            ? UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $product->id)
                ->pluck('finishing_option_id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all()
            : $allFinishIds;

        return response()->json([
            'status'              => 'success',
            'message'             => 'Product finishes updated.',
            'has_custom_finishes' => $hasCustomFinishes,
            'selected_finish_ids' => $selectedFinishIds,
        ]);
    }

    public function syncFinishProducts(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'finish_id'             => 'required|exists:finishing_options,id',
            'selected_product_ids'  => 'nullable|array',
            'selected_product_ids.*' => 'integer|exists:us_customer_order_img,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $finish = FinishingOption::find($request->finish_id);
        if ($finish->select_type === 'permanent_selected') {
            return response()->json([
                'status'  => 'error',
                'message' => 'This finish is permanently selected and cannot be changed.',
            ], 422);
        }

        $finishId = (int) $finish->id;
        $selectedProductIds = collect($request->input('selected_product_ids', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $products = UsCustomerOrderImg::where('type', $finish->file_type)
            ->where('status', 1)
            ->get();

        $allFinishIds = $this->getAllFinishIdsForCategory((int) $finish->file_type);
        $updatedProducts = [];

        DB::transaction(function () use ($products, $finishId, $selectedProductIds, $allFinishIds, &$updatedProducts) {
            foreach ($products as $product) {
                $currentSelected = $this->resolveProductSelectedFinishIds($product->id, $allFinishIds);
                $shouldHave = in_array($product->id, $selectedProductIds, true);

                if ($shouldHave) {
                    $currentSelected[] = $finishId;
                } else {
                    $currentSelected = array_values(array_filter(
                        $currentSelected,
                        fn ($id) => $id !== $finishId
                    ));
                }

                $updatedProducts[$product->id] = $this->persistProductFinishIds($product, $currentSelected, $allFinishIds);
            }
        });

        return response()->json([
            'status'           => 'success',
            'message'          => 'Products updated for this finish.',
            'updated_products' => $updatedProducts,
        ]);
    }

    private function getAllFinishIdsForCategory(int $categoryId): array
    {
        return FinishingOption::where('file_type', $categoryId)
            ->where('status_active', 1)
            ->whereNotNull('finishing_attribute')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();
    }

    private function resolveProductSelectedFinishIds(int $productId, array $allFinishIds): array
    {
        $current = UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $productId)
            ->pluck('finishing_option_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return empty($current) ? $allFinishIds : $current;
    }

    /**
     * @return array{has_custom_finishes: bool, selected_finish_ids: int[]}
     */
    private function persistProductFinishIds(UsCustomerOrderImg $product, array $selectedFinishIds, array $allFinishIds): array
    {
        $permanentFinishIds = FinishingOption::where('file_type', $product->type)
            ->where('select_type', 'permanent_selected')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $selectedFinishIds = array_values(array_unique(array_merge(
            array_values(array_intersect($selectedFinishIds, $allFinishIds)),
            $permanentFinishIds
        )));
        sort($selectedFinishIds);

        $allFinishIdsSorted = $allFinishIds;
        sort($allFinishIdsSorted);

        UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $product->id)->delete();

        if ($selectedFinishIds !== $allFinishIdsSorted) {
            $finishSelectTypes = FinishingOption::whereIn('id', $selectedFinishIds)
                ->pluck('select_type', 'id');

            foreach ($selectedFinishIds as $selectedFinishId) {
                UsCustomerOrderImgFinishingOption::create([
                    'us_customer_order_img_id' => $product->id,
                    'finishing_option_id'        => $selectedFinishId,
                    'select_type'                => $finishSelectTypes[$selectedFinishId] ?? '',
                ]);
            }
        }

        $hasCustomFinishes = UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $product->id)->exists();

        return [
            'has_custom_finishes' => $hasCustomFinishes,
            'selected_finish_ids' => $hasCustomFinishes
                ? UsCustomerOrderImgFinishingOption::where('us_customer_order_img_id', $product->id)
                    ->pluck('finishing_option_id')
                    ->map(fn ($id) => (int) $id)
                    ->values()
                    ->all()
                : $allFinishIds,
        ];
    }

    private function getFinishesGroupedByAttribute(int $categoryId): array
    {
        $finishes = DB::table('finishing_attributes as fa')
            ->join('finishing_options as fo', 'fa.id', '=', 'fo.finishing_attribute')
            ->where('fo.file_type', $categoryId)
            ->where('fo.status_active', 1)
            ->whereNotNull('fo.finishing_attribute')
            ->whereNotIn('fa.name', ['old', 'dev'])
            ->select(
                'fa.id as attribute_id',
                'fa.name as attribute_name',
                'fo.id as finish_id',
                'fo.name as finish_name',
                'fo.select_type',
                'fo.p_finish_id'
            )
            ->orderBy('fa.default_piriority')
            ->orderBy('fo.order_no')
            ->get();

        $grouped = [];
        foreach ($finishes as $row) {
            if (!empty($row->p_finish_id)) {
                continue;
            }

            $attributeName = $row->attribute_name;
            if (!isset($grouped[$attributeName])) {
                $grouped[$attributeName] = [];
            }

            $grouped[$attributeName][] = [
                'id'          => (int) $row->finish_id,
                'name'        => $row->finish_name,
                'select_type' => $row->select_type,
                'locked'      => $row->select_type === 'permanent_selected',
            ];
        }

        return $grouped;
    }

    private function flattenFinishIds(array $finishesByAttribute): array
    {
        $ids = [];
        foreach ($finishesByAttribute as $finishes) {
            foreach ($finishes as $finish) {
                $ids[] = (int) $finish['id'];
            }
        }

        sort($ids);

        return array_values(array_unique($ids));
    }
}
