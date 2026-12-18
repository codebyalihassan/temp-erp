<?php

namespace App\Services;

use App\FinishingAttribute;
use App\FinishingOption;
use App\Pdf;
use App\Models\ChinaAiUnitCostApiLog;
use App\Models\Customer;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsOrderMaterial;
use App\QueryDetailFinishing;
use App\SkuName;
use App\UpsShipmentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Saves a China AI unit-cost API request as a complete mylar quote, following
 * CustomQuoteController::createCustomQuery: create() builds the query, detail, CAD, finishes and SKUs;
 * finalize() adds weight, tier prices and the quote version once the China AI prices are known.
 */
class ChinaAiUnitCostQueryService
{
    public const SHIPMENT_OPTIONS = [
        9 => '12 - 15 Business Days',
        2 => '28 - 35 Business Days',
    ];

    /** Flat $/kg rate for the conditional 20–22 day option. */
    public const DEFAULT_FINAL_COST_FOR_22_DAYS = 28.0;

    /** Min USA running meters per SKU required to offer the 20–22 day option for a tier. */
    public const MIN_RUNNING_METER_PER_SKU_FOR_22_DAYS = 2000;

    public const TURNAROUND_20_22 = '20 - 22 Business Days';

    private const MYLAR_DETAIL_TYPE = 2;
    private const MYLAR_FINISH_FILE_TYPE = 1;
    private const QUOTE_CREATED_STATUS = 4;
    private const DEFAULT_QUERY_ID = 21772;

    /**
     * @param array{
     *     product: UsCustomerOrderImg,
     *     material: UsOrderMaterial,
     *     dimension: float[],
     *     micron: float,
     *     quantity: int,
     *     no_of_skus: int,
     *     finish_ids: int[],
     *     shipment_service_id: int,
     *     customer_id: int|null,
     *     new_customer?: array{name: string, company_name?: string|null, email: string, phone?: string|null}|null,
     *     sale_representative_id: int|null,
     *     default_sale_representative_id: int|null,
     *     job_name: string
     * } $input
     * @return array{query: UsCustomerOrderLastest, detail: UsCustomerOrderLatestDetails}
     */
    public function create(array $input): array
    {
        return DB::transaction(function () use ($input) {
            $query = $this->createQuery($input);
            $detail = $this->createDetail($query, $input);
            $this->attachCad($query, $detail, $input);
            $this->attachFinishes($detail, $input['finish_ids']);
            $this->attachSkus($detail);

            return ['query' => $query, 'detail' => $detail];
        });
    }

    /**
     * @param array<int, array{unit_cost: float|null, total_price: float|null}|null> $tierPrices keyed 1..3
     */
    public function finalize(UsCustomerOrderLastest $query, UsCustomerOrderLatestDetails $detail, array $tierPrices, int $logId): bool
    {
        return DB::transaction(function () use ($query, $detail, $tierPrices, $logId) {
            $query = UsCustomerOrderLastest::lockForUpdate()->findOrFail($query->id);
            if ($this->latestPricingLog($query->id)?->id !== $logId) {
                return false;
            }

            $this->calculateWeight($detail);
            $this->applyTierPrices($detail, $tierPrices);
            $this->markQuoted($query, $detail);

            return true;
        });
    }

    /**
     * @return string[] turnaround labels clients may pass to the PDF selector
     */
    public static function selectableTurnaroundTimes(): array
    {
        return array_values(array_unique(array_merge(
            array_values(self::SHIPMENT_OPTIONS),
            [self::TURNAROUND_20_22]
        )));
    }

    public function selectPricingOption(int $quoteId, string $turnaround, int $tier): array
    {
        return DB::transaction(function () use ($quoteId, $turnaround, $tier) {
            $quote = UsCustomerOrderLastest::with('customer', 'sale_represent')->lockForUpdate()->find($quoteId);
            if (!$quote) {
                throw new HttpException(404, 'Quote not found.');
            }
            $log = Schema::hasColumns('china_ai_unit_cost_api_logs', ['query_id', 'query_detail_id'])
                ? $this->latestPricingLog($quoteId) : null;
            if (!$log || $log->response_status !== 200 || $log->query_error) {
                throw new HttpException(409, 'No completed API pricing is available for this quote.');
            }

            $options = $log->calculation['pricing_options'] ?? [];
            $option = collect($options)->firstWhere('turnaround_time', $turnaround);
            $tiers = $option['tiers'] ?? [];
            $selected = $this->findTierPrice($tiers, $tier);
            if (!isset($selected['unit_cost'], $selected['total_price'])) {
                throw new HttpException(409, 'Pricing is unavailable for the selected turnaround and tier.');
            }

            $detail = UsCustomerOrderLatestDetails::with('material', 'shipmentService')
                ->where('us_customer_order_id', $quoteId)->lockForUpdate()->find($log->query_detail_id);
            if (!$detail) {
                throw new HttpException(409, 'The priced quote detail is no longer available.');
            }
            $pricedQuote = $log->response_payload['data'] ?? [];
            if ((int) $detail->image !== (int) $log->product_id
                || (int) $detail->board_id !== (int) $log->material_id
                || (array_key_exists('customer_id', $pricedQuote) && (int) $quote->customer_id !== (int) $pricedQuote['customer_id'])) {
                throw new HttpException(409, 'The quote has changed. Request new pricing first.');
            }

            foreach ([1, 2, 3] as $number) {
                $price = $this->findTierPrice($tiers, $number);
                if ($price === null) {
                    continue;
                }
                $qty = (int) array_sum((array) json_decode($detail->{'sku_qty' . $number} ?? '[]', true));
                if (isset($price['qty']) && (int) $price['qty'] !== $qty) {
                    throw new HttpException(409, 'The quote quantities have changed. Request new pricing first.');
                }
                $this->setTierPrice($detail, $number, $price['unit_cost'] ?? null, $price['total_price'] ?? null);
            }
            $selectedSource = $selected['source'] ?? 'china_ai';
            $detail->production_country = in_array($selectedSource, ['usa', 'usa_22_day'], true) ? 3 : 2;
            $serviceId = array_search($turnaround, self::SHIPMENT_OPTIONS, true);
            if ($serviceId !== false) {
                $detail->ups_service = $serviceId;
            }
            $detail->time = $turnaround;
            $detail->selected_tier = json_encode([$tier]);
            if ($detail->isDirty()) {
                $detail->save();
                $this->markQuoted($quote, $detail);
            }

            return ['quote' => $quote, 'detail' => $detail];
        });
    }

    /**
     * @param  array<int, array>  $tiers
     */
    private function findTierPrice(array $tiers, int $tier): ?array
    {
        foreach ($tiers as $index => $price) {
            if (!is_array($price)) {
                continue;
            }
            $number = (int) ($price['tier'] ?? ($index + 1));
            if ($number === $tier) {
                return $price;
            }
        }

        return null;
    }

    private function latestPricingLog(int $quoteId): ?ChinaAiUnitCostApiLog
    {
        return ChinaAiUnitCostApiLog::where('query_id', $quoteId)->orderByDesc('id')->first();
    }

    private function attachCad(UsCustomerOrderLastest $query, UsCustomerOrderLatestDetails $detail, array $input): void
    {
        $pdf = ($detail->pdf_id ? Pdf::find($detail->pdf_id) : null) ?? new Pdf();
        $pdf->product_type = 1;
        $pdf->product = $input['product']->id;
        $pdf->customer_id = $query->customer_id;
        $pdf->user_id = $query->sale_representative_id;
        $pdf->dimension = $detail->dimension;
        $pdf->dieline_type = 1;
        if (!$pdf->exists) {
            $pdf->p_id = getCadParentId($query->id);
            $pdf->serial = generateUniqueSerialForPdf();
        }
        $pdf->send_to_dieline = 3;
        $pdf->name = $input['job_name'];
        $pdf->is_auto = 1;
        $pdf->area_auto = 1;
        $pdf->save();

        $detail->pdf_id = $pdf->id;
        $detail->save();

        $query->cads()->syncWithoutDetaching([$pdf->id]);
    }

    private function calculateWeight(UsCustomerOrderLatestDetails $detail): void
    {
        try {
            weight_calculate_single_detail($detail);
        } catch (\Throwable $e) {
            // Weight is recalculated later in the ERP; the quote must still be saved.
        }
    }

    /**
     * @param array<int, array{unit_cost: float|null, total_price: float|null}|null> $tierPrices keyed 1..3
     */
    private function applyTierPrices(UsCustomerOrderLatestDetails $detail, array $tierPrices): void
    {
        $detail->refresh();
        for ($tier = 1; $tier <= 3; $tier++) {
            $unit = round((float) ($tierPrices[$tier]['unit_cost'] ?? 0), 3);
            $total = (int) round((float) ($tierPrices[$tier]['total_price'] ?? 0));

            $this->setTierPrice($detail, $tier, $unit, $total);
        }
        $detail->save();
    }

    private function setTierPrice(UsCustomerOrderLatestDetails $detail, int $tier, ?float $unit, ?int $total): void
    {
        $detail->{'unit_cost' . $tier} = $unit === null ? null : (string) $unit;
        $detail->{'actual_cost' . $tier} = $detail->{'unit_cost' . $tier};
        $detail->{'final_unit_price' . $tier} = $detail->{'unit_cost' . $tier};
        $detail->{'price' . $tier} = $total === null ? null : (string) $total;
        $detail->{'final_price' . $tier} = $detail->{'price' . $tier};
    }

    private function markQuoted(UsCustomerOrderLastest $query, UsCustomerOrderLatestDetails $detail): void
    {
        $query->version = ($query->version ?? 0) + 1;
        $query->quote_date = now();
        $query->quote_by = $query->sale_representative_id;
        $query->save();

        createNewVersionForQuote($detail->id);
    }

    private function createQuery(array $input): UsCustomerOrderLastest
    {
        $query = UsCustomerOrderLastest::lockForUpdate()->find(self::DEFAULT_QUERY_ID) ?? new UsCustomerOrderLastest();
        if (!$query->exists) {
            $query->ref_order_id = ((int) UsCustomerOrderLastest::max('ref_order_id')) + 1;
        }
        $query->job_date = date('Y-m-d');
        $query->sale_representative_id = $input['sale_representative_id']
            ?? $query->sale_representative_id
            ?? $input['default_sale_representative_id'];
        if (isset($input['new_customer'])) {
            $query->customer_id = $this->createCustomer($input['new_customer'], $query->sale_representative_id)->id;
        } elseif ($input['customer_id'] || !$query->exists) {
            $query->customer_id = $input['customer_id'];
        }
        $query->query_project_name = $input['job_name'];
        $query->quick_quote = 10;
        $query->status_order = self::QUOTE_CREATED_STATUS;
        $query->status_active = 1;
        $query->status_for_die = 2;
        $query->save();

        return $query;
    }

    private function createCustomer(array $info, ?int $saleRepresentativeId): Customer
    {
        $customer = new Customer();
        $customer->name = $info['name'];
        $customer->company_name = $info['company_name'] ?? $info['name'];
        $customer->email = $info['email'];
        $customer->phone_no = $info['phone'] ?? null;
        $customer->sale_representative = $saleRepresentativeId;
        $customer->company_id = 1;
        $customer->country_id = 2;
        $customer->currency_id = 2;
        $customer->type = 'USA';
        $customer->status_active = 1;
        $customer->save();

        return $customer;
    }

    private function createDetail(UsCustomerOrderLastest $query, array $input): UsCustomerOrderLatestDetails
    {
        $noOfSkus = max(1, (int) $input['no_of_skus']);
        $quantity = (int) $input['quantity'];
        $micron = (float) $input['micron'];
        $upsService = UpsShipmentService::find($input['shipment_service_id']);

        $skuNames = [];
        for ($i = 1; $i <= $noOfSkus; $i++) {
            $skuNames[] = 'SKU ' . $i;
        }

        $detail = UsCustomerOrderLatestDetails::where('us_customer_order_id', $query->id)->orderBy('id')->first()
            ?? new UsCustomerOrderLatestDetails();
        $detail->us_customer_order_id = $query->id;
        $detail->job_name = $input['job_name'];
        $detail->board_id = $input['material']->id;
        $detail->image = $input['product']->id;
        $detail->type = self::MYLAR_DETAIL_TYPE;
        $detail->production_country = 2;
        $detail->unit = 'mm';
        $detail->dimension = json_encode(array_values($input['dimension']));
        $detail->no_of_qty = $noOfSkus;
        $detail->sku_name = json_encode($skuNames);
        $detail->sku_qty1 = json_encode(array_fill(0, $noOfSkus, $quantity));
        $detail->sku_qty2 = json_encode(array_fill(0, $noOfSkus, $quantity * 2));
        $detail->sku_qty3 = json_encode(array_fill(0, $noOfSkus, $quantity * 4));
        $detail->selected_tier = json_encode([1, 2, 3]);
        $detail->thickness_micro = $micron;
        $detail->thickness_mil = round($micron / 25.4, 3);
        $detail->ups_service = $upsService->id ?? $input['shipment_service_id'];
        $detail->time = $upsService->time ?? null;
        $detail->shipping = 0;
        $detail->shipping_charges = 0;
        $detail->hanghole = 0;
        $detail->tear_notch = 0;
        $detail->save();

        try {
            $detail->area = $detail->area_calculate_check;
            $detail->save();
        } catch (\Throwable $e) {
            // Area is recalculated later in the ERP; the query must still be saved.
        }

        return $detail;
    }

    private function attachFinishes(UsCustomerOrderLatestDetails $detail, array $finishIds): void
    {
        $finishIds = array_values(array_unique(array_filter(array_map('intval', $finishIds))));

        $finishingOptions = FinishingOption::whereIn('id', $finishIds ?: [0])
            ->where('file_type', self::MYLAR_FINISH_FILE_TYPE)
            ->get();

        $finishesByAttribute = $finishingOptions->groupBy('finishing_attribute')->map(function ($items) {
            return $items->pluck('name')->values()->all();
        })->toArray();

        $saveColumns = FinishingAttribute::whereIn('id', array_keys($finishesByAttribute))
            ->pluck('save_column_name', 'id')
            ->toArray();

        $columns = [];
        foreach ($finishesByAttribute as $attributeId => $names) {
            $column = $saveColumns[$attributeId] ?? null;
            if (!$column) {
                continue;
            }
            $columns[$column] = array_merge($columns[$column] ?? [], $names);
        }

        $detail->hole = null;
        if (!empty($columns['hanghole']) && containsYes($columns['hanghole'])) {
            $detail->hanghole = 1;
            removeYes($columns['hanghole']);
            $detail->hole = array_values($columns['hanghole'])[0] ?? null;
        }
        if (!empty($columns['tear_notch']) && containsYes($columns['tear_notch'])) {
            $detail->tear_notch = 1;
        }

        $detail->first = json_encode($columns['first'] ?? null);
        $detail->pasting = json_encode($columns['pasting'] ?? null);
        $detail->glass = json_encode($columns['glass'] ?? null);
        $detail->extra_finishes = json_encode($columns['extra_finishes'] ?? null);
        $detail->zipper = $columns['zipper'][0] ?? null;
        $detail->save();

        $selectedIds = $finishingOptions->pluck('id')->all();
        QueryDetailFinishing::where('query_detail_id', $detail->id)
            ->whereNotIn('finishing_id', $selectedIds ?: [0])
            ->delete();

        foreach ($selectedIds as $finishId) {
            $finishing = QueryDetailFinishing::where('query_detail_id', $detail->id)
                ->where('finishing_id', $finishId)
                ->first() ?? new QueryDetailFinishing();
            $finishing->query_detail_id = $detail->id;
            $finishing->finishing_id = $finishId;
            $finishing->status = 1;
            $finishing->save();
        }
    }

    private function attachSkus(UsCustomerOrderLatestDetails $detail): void
    {
        $skuNames = json_decode($detail->sku_name, true) ?: [];
        $skuQty1 = json_decode($detail->sku_qty1, true) ?: [];
        $skuQty2 = json_decode($detail->sku_qty2, true) ?: [];
        $skuQty3 = json_decode($detail->sku_qty3, true) ?: [];

        $existingSkus = SkuName::where('query_detail_id', $detail->id)->orderBy('id')->get()->values();
        $existingSkus->slice(count($skuNames))->each(function (SkuName $sku) {
            $sku->delete();
        });

        foreach (array_values($skuNames) as $index => $name) {
            $sku = $existingSkus->get($index) ?? new SkuName();
            $sku->query_detail_id = $detail->id;
            $sku->name = $name;
            $sku->tier1 = $skuQty1[$index] ?? 0;
            $sku->tier2 = $skuQty2[$index] ?? 0;
            $sku->tier3 = $skuQty3[$index] ?? 0;
            $sku->ComponentName = $detail->order_no . '_' . ($index + 1);
            $sku->save();
        }
    }
}
