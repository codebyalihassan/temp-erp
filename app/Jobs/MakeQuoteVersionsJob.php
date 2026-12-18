<?php

namespace App\Jobs;

use App\Audit;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class MakeQuoteVersionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 7200;

    public $tries = 1;

    public function handle(): void
    {
        $columns = getColumnsForQuoteVersions();
        $emptyRow = DB::table('us_customer_order_latest_details')->select($columns)->where("id", 1)->first();
        $columnsWithDefaultValues = [
            'area_auto' => 0,
            'area_required' => 0,
            'process_auto' => 0,
            'discuss_with_ceo' => 0,
            'estimate_tier' => null,
            'label_type' => null,
            'board_id' => null,
            'no_of_qty' => null,
            'type' => null,
            'us_customer_order_id' => null,
            'design_id' => null,
            'reprint_order_id' => null,
            'sheet_ups' => 6,
        ];
        $emptyRow = collect($emptyRow)->mapWithKeys(function ($value, $key) use ($columnsWithDefaultValues) {
            if (in_array($key, array_keys($columnsWithDefaultValues))) {
                $value = $columnsWithDefaultValues[$key];
            } else {
                $value = ($value !== '' && !is_null($value)) ? '' : $value;
            }
            return [$key => $value];
        })->toArray();
        $queryIds  = [];

        // $queryIds = [14887];
// 

        $queryVersionTimesRaw = [];
        Audit::where("auditable_type", "App\Models\UsCustomerOrderLastest")
            ->whereJsonContains("new_values->status_order", 4)
            ->when(count($queryIds) > 0, function ($query) use ($queryIds) {
                $query->whereIn('auditable_id', $queryIds);
            })
            ->orderBy("id")
            ->select(['id', 'auditable_id', 'created_at', 'user_id', 'new_values'])
            ->chunkById(5000, function ($audits) use (&$queryVersionTimesRaw) {
                foreach ($audits as $a) {
                    $newValues = json_decode($a->new_values, true);
                    $arr = ['created_at' => $a->created_at, 'user_id' => $a->user_id ?? null];
                    if (array_key_exists('discuss_with_ceo', $newValues)) {
                        $arr['discuss_with_ceo'] = $newValues['discuss_with_ceo'];
                    }
                    $queryVersionTimesRaw[$a->auditable_id][] = $arr;
                }
            });

        $queryVersionTimes = [];
        foreach ($queryVersionTimesRaw as $queryId => $items) {
            usort($items, function ($a, $b) {
                return strcmp($a['created_at'], $b['created_at']);
            });
            $version = [];
            $end = null;
            $discuss_with_ceo = 0;
            foreach ($items as $key => $item) {
                $discuss_with_ceo = $item['discuss_with_ceo'] ?? $discuss_with_ceo;
                $created_at = $item['created_at'];
                $user_id = $item['user_id'] ?? null;
                $start = $key == 0 ? '2000-01-01 00:00:00' : $end;
                $end = date('Y-m-d H:i:s', strtotime($created_at . ' +20 seconds'));
                $version[] = ['start' => $start, 'end' => $end, 'user_id' => $user_id, 'discuss_with_ceo' => $discuss_with_ceo];
            }
            $queryVersionTimes[$queryId] = $version;
        }
        unset($queryVersionTimesRaw);

        // Preload customer_id for all queries (us_customer_order_latests)
        $customerByQueryId = DB::table('us_customer_order_latests')
            ->whereIn('id', array_keys($queryVersionTimes))
            ->pluck('customer_id', 'id')
            ->toArray();
            
        // Preload customer_id for all queries (us_customer_order_latests)
        $saleRepByQueryId = DB::table('us_customer_order_latests')
        ->whereIn('id', array_keys($queryVersionTimes))
        ->pluck('sale_representative_id', 'id')
        ->toArray();

        $approvedVersions = DB::table('invoice_details')
            ->join('us_customer_order', 'invoice_details.id', '=', 'us_customer_order.invoice_detail_id')
            ->join('us_customer_order_latest_details', 'us_customer_order_latest_details.id', '=', 'invoice_details.query_detail_id')
            ->where('us_customer_order.new_status', 3)

            ->select('invoice_details.query_detail_id', 'invoice_details.unit_quantity', 'us_customer_order_latest_details.id', 'sku_qty1', 'sku_qty2', 'sku_qty3')
            ->get()->mapWithKeys(function ($item) {
                $qty1 = array_sum(json_decode($item->sku_qty1, true));
                $qty2 = array_sum(json_decode($item->sku_qty2, true));
                $qty3 = array_sum(json_decode($item->sku_qty3, true));
                $approvedQty = $item->unit_quantity;
                if ($qty1 == $approvedQty) {
                    $tier = 1;
                } else if ($qty2 == $approvedQty) {
                    $tier = 2;
                } else if ($qty3 == $approvedQty) {
                    $tier = 3;
                } else {
                    $tier = 0;
                }
                return [$item->query_detail_id => $tier];
            })->toArray();

        DB::table('quote_versions')->truncate();
        $insertBatch = [];
        $insertBatchSize = 500;

        foreach ($queryVersionTimes as $queryId => $versions) {
            $detailIdsForQuery = DB::table('us_customer_order_latest_details')
                ->where('us_customer_order_id', $queryId)
                ->pluck('id')
                ->toArray();
            if (empty($detailIdsForQuery)) {
                continue;
            }

            $detailAuditsChunk = Audit::where("auditable_type", "App\Models\UsCustomerOrderLatestDetails")
                ->whereIn('auditable_id', $detailIdsForQuery)
                ->orderBy("auditable_id")
                ->get()
                ->groupBy("auditable_id")
                ->map(function ($audits) {
                    $foundCreated = false;
                    return $audits->filter(function ($audit) use (&$foundCreated) {
                        if (!$foundCreated && $audit->event === 'created') {
                            $foundCreated = true;
                        }
                        return $foundCreated;
                    });
                });

            foreach ($detailAuditsChunk as $detailId => $audits) {
                $dataForVersion = $emptyRow;
                $dataForVersion["query_detail_id"] = $detailId;
                $dataForVersion["customer_id"] = $customerByQueryId[$queryId] ?? null;
                $dataForVersion["sale_rep_id"] = $saleRepByQueryId[$queryId] ?? null;
                foreach ($versions as $versionIndex => $timeRange) {
                    if (!isset($detailAuditsChunk[$detailId])) {
                        continue;
                    }
                    $audits = $detailAuditsChunk[$detailId]->whereBetween('created_at', [$timeRange['start'], $timeRange['end']]);
                    if ($audits->isEmpty()) {
                        continue;
                    }

                    $dataForVersion["created_at"] = $audits->max("created_at");
                    $dataForVersion["updated_at"] = $audits->max("updated_at");
                    $dataForVersion["quote_by"] = $timeRange["user_id"];
                    $dataForVersion["discuss_with_ceo"] = $timeRange["discuss_with_ceo"];
                    foreach ($audits as $audit) {
                        $new_values = json_decode($audit->new_values, true) ?? [];
                        foreach ($new_values as $key => $value) {
                            if (array_key_exists($key, $dataForVersion)) {
                                $dataForVersion[$key] = $value;
                            }
                        }
                    }
                    if(array_key_last($versions) == $versionIndex){
                        $dataForVersion["approved"] = $approvedVersions[$detailId] ?? 0;
                    }else{
                        $dataForVersion["approved"] = 0;  
                    }
                    $insertBatch[] = $dataForVersion;
                    if (count($insertBatch) >= $insertBatchSize) {
                        DB::table('quote_versions')->insert($insertBatch);
                        $insertBatch = [];
                    }
                }
            }
            unset($detailAuditsChunk);
        }
        if (count($insertBatch) > 0) {
            DB::table('quote_versions')->insert($insertBatch);
        }

        \Log::info('MakeQuoteVersionsJob completed.');
    }





    function handleOld()
    {
        $columns = getColumnsForQuoteVersions();
        $emptyRow = DB::table('us_customer_order_latest_details')->select($columns)->where("id", 1)->first();
        $columnsWithDefaultValues = [
            'area_auto' => 0,
            'area_required' => 0,
            'process_auto' => 0,
            'estimate_tier' => null,
            'label_type' => null,
            'board_id' => null,
            'no_of_qty' => null,
            'type' => null,
            'us_customer_order_id' => null,
            'design_id' => null,
            'reprint_order_id' => null,
            'sheet_ups' => 6,
        ];
        $emptyRow = collect($emptyRow)->mapWithKeys(function ($value, $key) use ($columnsWithDefaultValues) {
            if (in_array($key, array_keys($columnsWithDefaultValues))) {
                $value = $columnsWithDefaultValues[$key];
            } else {
                $value = ($value !== '' && !is_null($value)) ? '' : $value;
            }
            return [$key => $value];
        })->toArray();

        $queryVersionTimesRaw = Audit::where("auditable_type", "App\Models\UsCustomerOrderLastest")
            ->whereJsonContains("new_values->status_order", 4)
            ->orderBy("id")
            ->select(['id', 'auditable_id', 'created_at', 'new_values', 'user_id'])->get()->groupBy("auditable_id");



        $queryVersionTimes = [];
        foreach ($queryVersionTimesRaw as $queryId => $audits) {
            $version = [];
            $end = null;
            $discuss_with_ceo = 0;
            foreach ($audits as $key => $audit) {
                $newValues = json_decode($audit->new_values, true);
                if (array_key_exists('discuss_with_ceo', $newValues)) {
                    $discuss_with_ceo = $newValues['discuss_with_ceo'];
                }
                $start = $key == 0 ? '2000-01-01 00:00:00' : $end;
                $end = date('Y-m-d H:i:s', strtotime($audit->created_at . ' +20 seconds'));
                $version[] = ['start' => $start, 'end' => $end, 'discuss_with_ceo' => $discuss_with_ceo, 'quote_by' => $audit->user_id ?? null];
            }
            $queryVersionTimes[$queryId] = $version;
        }



        $detailIds = DB::table('us_customer_order_latest_details')
            ->whereIn('us_customer_order_id', $queryVersionTimesRaw->keys())
            ->pluck('id')
            ->toArray();

        $detailIdsGroupByQueryId = DB::table('us_customer_order_latest_details')
            ->whereIn('id', $detailIds)
            ->select('id', 'us_customer_order_id')
            ->get()
            ->groupBy('us_customer_order_id')->mapWithKeys(function ($item) {
                $ids = $item->pluck('id')->toArray();
                return [$item->first()->us_customer_order_id => $ids];
            });

        $detailAudits = Audit::where("auditable_type", "App\Models\UsCustomerOrderLatestDetails")
            ->whereIn('auditable_id', $detailIds)
            ->orderBy("id")
            ->select(['id', 'auditable_id', 'created_at', 'new_values'])->get();

        $allVersions = [];
        DB::table('quote_versions')->truncate();
        foreach ($queryVersionTimes as $queryId => $versions) {

            foreach ($versions as $version) {

                $__d_ids = @$detailIdsGroupByQueryId[$queryId] ?? null;
                if (!$__d_ids) {
                    continue;
                }

                $audits = $detailAudits->whereIn('auditable_id', $detailIdsGroupByQueryId[$queryId])->whereBetween('created_at', [$version['start'], $version['end']]);
                if ($audits->isEmpty()) {
                    continue;
                }
                $auditsGroupById = $audits->groupBy('auditable_id');
                foreach ($auditsGroupById as $detailId => $audits) {
                    $dataForVersion = $emptyRow;
                    $dataForVersion["query_detail_id"] = $detailId;
                    $dataForVersion["created_at"] = $audits->max("created_at");
                    $dataForVersion["updated_at"] = $audits->max("updated_at");
                    $dataForVersion["discuss_with_ceo"] = $version['discuss_with_ceo'];
                    $dataForVersion["quote_by"] = $version['quote_by'];
                    foreach ($audits as $audit) {
                        $new_values = json_decode($audit->new_values, true);
                        foreach ($new_values as $key => $value) {
                            if (array_key_exists($key, $dataForVersion)) {
                                $dataForVersion[$key] = $value;
                            }
                        }
                    }
                    $allVersions[] = $dataForVersion;
                    if (count($allVersions) == 399) {
                        DB::table('quote_versions')->insert($allVersions);
                        $allVersions = [];
                        usleep(500000);
                    }
                    // dd($dataForVersion);
                }
            }
        }
        if (count($allVersions) > 0) {
            DB::table('quote_versions')->insert($allVersions);
        }
    }
}
