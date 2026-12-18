<?php

namespace App\Http\Controllers;

use App\FinishingAttribute;
use App\FinishingOption;
use App\Models\Invoice;
use App\QueryDetailFinishing;
use App\Models\InvoiceChangeRequest;
use App\Models\InvoiceDetail;
use App\Models\UsCustomerOrderLatestDetails;
use App\Traits\InvoiceUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ChangingInvoiceController extends Controller
{
    use InvoiceUpdate;
//     public function changeInvoiceRequest(Request $request, $id)
//     {
//         $user = Auth::user();
//         $estimateInvoice = Invoice::find($id);
//         if (!$estimateInvoice) {
//             return redirect('admin/us-estimate-invoice')->with(['message' => 'Invoice not found.', 'alert-type' => 'error']);
//         }

//         $cads = \App\Pdf::with(["manual_design:id,cad_id,name"])
//             ->selectRaw("
//         id,product,product_type,cad_no,cad_id,name,
//         CASE
//             WHEN JSON_VALID(dimension) THEN
//                 CONCAT_WS(',',
//                     JSON_UNQUOTE(JSON_EXTRACT(dimension, '$[0]')),
//                     JSON_UNQUOTE(JSON_EXTRACT(dimension, '$[1]')),
//                     JSON_UNQUOTE(JSON_EXTRACT(dimension, '$[2]')),
//                     JSON_UNQUOTE(JSON_EXTRACT(dimension, '$[3]'))
//                 )
//             ELSE '0,0,0'
//         END as dimension
//     ")
//             ->where("customer_id", $estimateInvoice->customer_id)
//             ->where("dieline_type", 1)
//             ->whereNotNull("product_type")
//             ->whereNotNull("product")
//             ->get();

//         if (checkUserRoles("admin") || (checkUserRoles("sales") && $user->id == $estimateInvoice->sale_rep)) {
//             $order_taking = $estimateInvoice->main_rfq_query;
//             return view('vendor.voyager.invoice_changing.edit', compact('estimateInvoice', 'order_taking', 'cads'));
//         }
//         return redirect('admin/us-estimate-invoice')->with(['message' => 'Access Denied', 'alert-type' => 'error']);
//     }
//     public function changeInvoiceRequestPost(Request $request, $id)
//     {
//         $orderDetailIds = $request->input('order_detail_ids', []);
//         $changing = [];

//         $invoice = Invoice::with('estimate.estimate_detail')->find($id);
//         $invoiceDetailsByDetailId = InvoiceDetail::where('invoice_id', $id)
//             ->whereIn('query_detail_id', $orderDetailIds)
//             ->get()
//             ->keyBy('query_detail_id');

//         // Estimate se tier fallback (invoice detail mein selectedtier na ho to)
//         $estimateTierByDetailId = collect();
//         if ($invoice && $invoice->estimate && $invoice->estimate->relationLoaded('estimate_detail')) {
//             $estimateTierByDetailId = $invoice->estimate->estimate_detail->keyBy('query_detail_id');
//         } elseif ($invoice && $invoice->estimate) {
//             $estimateTierByDetailId = $invoice->estimate->estimate_detail()->get()->keyBy('query_detail_id');
//         }

//         foreach ($orderDetailIds as $key => $orderDetailId) {
//             $newData = [
//                 'order_detail_id'     => $orderDetailId,
//                 'ups_service'         => $request->input("ups_service.{$key}"),
//                 'time'                => $request->input("time.{$key}"),
//                 'job_name'            => $request->input("job_name.{$key}"),
//                 'no_of_sku'           => $request->input("no_of_sku.{$key}"),
//                 'sku_name'            => $this->normalizeRequestArray($request->input("sku_name.{$key}", [])),
//                 'sku_qty1'            => $this->normalizeRequestArray($request->input("sku_qty1.{$key}", []), true),
//                 'board_id'            => $request->input("board_id.{$key}"),
//                 'all_finishing'       => $this->normalizeRequestArray($request->input("all_finishing.{$key}", []), false),
//                 'color'               => $this->normalizeRequestArray($request->input("color.{$key}", [])),
//                 'special_requirement' => $request->input("special_requirement.{$key}"),
//                 'dimensionall'        => $this->normalizeRequestArray($request->input("dimensionall.{$key}", []), true),
//                 'thickness_micro'     => $this->firstElement($request->input("micro.{$key}")),
//                 'thickness_mil'       => $this->firstElement($request->input("mil.{$key}")),
//             ];

//             $detail = UsCustomerOrderLatestDetails::find($orderDetailId);
//             if (!$detail) {
//                 $changing[] = [
//                     'order_detail_id' => $orderDetailId,
//                     'job_name'        => null,
//                     'has_changes'     => false,
//                     'error'           => 'Detail not found',
//                     'new_data'        => $newData,
//                     'changes'         => [],
//                 ];
//                 continue;
//             }

//             $invDetail = $invoiceDetailsByDetailId->get($orderDetailId);
//             $invoiceTier = 1;
//             $t = $invDetail ? (int) ($invDetail->selectedtier ?? 0) : 0;
//             if ($t >= 1 && $t <= 3) {
//                 $invoiceTier = $t;
//             } else {
//                 $estDetail = $estimateTierByDetailId->get($orderDetailId);
//                 if ($estDetail && ($t = (int) ($estDetail->selectedtier ?? 0)) >= 1 && $t <= 3) {
//                     $invoiceTier = $t;
//                 }
//             }

//             // Invoice jis tier par hai, request ki sku_qty1 usi tier par daal do; baaki tiers ko detail ki current value rehne do (tier 1 par auto na jaye)
//             $originalQty=$newData['sku_qty1'];
//             if($detail->no_of_qty==$request->no_of_sku[$key]){
//                 if ($invoiceTier == 1) {
//                     $newData['sku_qty1'] = $originalQty;
//                     $newData['sku_qty2'] = json_decode($detail->sku_qty2, true) ?? [];
//                     $newData['sku_qty3'] = json_decode($detail->sku_qty3, true) ?? [];

//                 }elseif ($invoiceTier == 2) {
//                     $newData['sku_qty2'] = $originalQty;
//                     $newData['sku_qty1'] = json_decode($detail->sku_qty1, true) ?? [];
//                     $newData['sku_qty3'] = json_decode($detail->sku_qty3, true) ?? [];
//                 }elseif ($invoiceTier == 3) {
//                     $newData['sku_qty3'] = $originalQty;
//                     $newData['sku_qty1'] = json_decode($detail->sku_qty1, true) ?? [];
//                     $newData['sku_qty2'] = json_decode($detail->sku_qty2, true) ?? [];

//                 }

//             }else {
//                 $originalQty=$newData['sku_qty1'];
//                 if ($invoiceTier === 1) {

//                     $newData['sku_qty1'] = $originalQty;
//                     $newData['sku_qty2'] = $this->multiplyArrayValues($originalQty, 1.5);
//                     $newData['sku_qty3'] = $this->multiplyArrayValues($originalQty, 2);

//                 } elseif ($invoiceTier === 2) {

//                     $newData['sku_qty2'] = $originalQty;
//                     $newData['sku_qty1'] = $this->multiplyArrayValues($originalQty, 0.5);
//                     $newData['sku_qty3'] = $this->multiplyArrayValues($originalQty, 1.5);

//                 } elseif ($invoiceTier === 3) {

//                     $newData['sku_qty3'] = $originalQty;
//                     $newData['sku_qty1'] = $this->multiplyArrayValues($originalQty, 0.5);
//                     $newData['sku_qty2'] = $this->multiplyArrayValues($originalQty, 0.75);
//                 }
//             }
// //            dd($newData);

//             $changes = $this->getDetailChanges($detail, $newData, $invoiceTier);

//             $changing[] = [
//                 'order_detail_id' => (int) $orderDetailId,
//                 'invoice_tier'    => $invoiceTier,
//                 'job_name'        => $detail->job_name,
//                 'has_changes'     => count($changes) > 0,
//                 'new_data'        => $newData,
//                 'changes'         => $changes,
//             ];
//         }

//         if (!$invoice) {
//             $invoice = Invoice::find($id);
//         }
//         $summary = $this->buildChangingSummary($invoice, $changing);
// //        dd($changing,$summary);

//         InvoiceChangeRequest::create([
//             'invoice_id'    => $id,
//             'submitted_by' => Auth::id(),
//             'changing_data' => $changing,
//             'summary'      => $summary,
//             'status'       => 'pending',
//         ]);
//         $this->hideInvoiceWhileApproving($invoice->po_num);

//         return redirect("/admin/query-account")->with([
//             'message'    => 'Change request submitted. Manager approval required.',
//             'alert-type' => 'success',
//         ]);
//     }
    public function multiplyArrayValues($array, $divisor)
    {
        return array_map(function ($value) use ($divisor) {
            return $value * $divisor;
        }, $array);
    }
    /**
     * Browse: pending change requests list for manager.
     */
    public function index(Request $request)
    {
        $requests = InvoiceChangeRequest::pending()
            ->with(['invoice', 'submittedByUser'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('vendor.voyager.invoice_changing.browse', compact('requests'));
    }

    /**
     * Show single change request detail (for modal or page).
     */
    public function show($id)
    {
        $changeRequest = InvoiceChangeRequest::with(['invoice', 'submittedByUser'])->findOrFail($id);
        return view('vendor.voyager.invoice_changing.show', compact('changeRequest'));
    }

    /**
     * Manager approve change request.
     */
    public function approve(Request $request, $id)
    {
        $changeRequest = InvoiceChangeRequest::pending()->findOrFail($id);
        $changing = $changeRequest->changing_data;

        DB::transaction(function () use ($changeRequest, $changing) {
            $hasQtyChange = false;
            // Qty, no of sku, ya finishing change par processing ma bhejo
            $processingTriggerKeys = ['no_of_sku', 'sku_qty1', 'sku_qty2', 'sku_qty3', 'all_finishing', 'thickness'];

            foreach ($changing as $item) {
                if (!empty($item['error']) || empty($item['has_changes'])) {
                    continue;
                }
                $changes = $item['changes'] ?? [];
                foreach ($processingTriggerKeys as $key) {
                    if (array_key_exists($key, $changes)) {
                        $hasQtyChange = true;
                        break;
                    }
                }
                $detail = UsCustomerOrderLatestDetails::find($item['order_detail_id'] ?? 0);
                if (!$detail || empty($item['new_data'])) {
                    continue;
                }
                $this->applyChangesToDetail($detail, $item['new_data']);
            }
            $changeRequest->update([
                'status'      => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);
            $query = $changeRequest->invoice->querymain;
            if ($query) {
                $query->load('order_Detail');
                $firstType = $query->order_Detail->first()->type ?? null;
                $hasDxf = $query->order_Detail->every(fn ($d) => !empty($d->dxf_file_path));
                $isFoldingAndReady = ($firstType == 1 && $hasDxf && $query->id > 4000);

                if ($hasQtyChange && $isFoldingAndReady) {
                    // Sirf folding carton processing par jaye
                    $query->status_order = 1;
                    $query->processing = 1;
                    $query->status_for_die = 2;
                    $query->status_name = null;
                    $query->save();
                    try {
                        $orderController = app(\App\Http\Controllers\UsCustomers\UsCustomerOrderControllerl::class);
                        $orderController->createXML($query->id);
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('Invoice change approve: createXML failed for query ' . $query->id . ': ' . $e->getMessage());
                    }
                } else {
                    // Baki sab (non-folding ya qty change nahi) → Price Revision, processing nahi
                    $query->status_order = 2;
                    $query->status_name = 'Price Revision Invoice Change';
                    $query->processing = 0;
                    $query->save();
                }
            }
        });

        return redirect('/admin/invoice-change-requests')->with([
            'message'    => 'Change request approved and applied.',
            'alert-type' => 'success',
        ]);
    }

    /**
     * Manager reject change request.
     */
    public function reject(Request $request, $id)
    {
        $changeRequest = InvoiceChangeRequest::pending()->findOrFail($id);
        $changeRequest->update([
            'status'        => 'rejected',
            'approved_by'   => Auth::id(),
            'approved_at'   => now(),
            'reject_reason' => $request->input('reject_reason'),
        ]);
        $this->showInvoiceAfterApproving($changeRequest->invoice->po_num);

        return redirect('/admin/invoice-change-requests')->with([
            'message'    => 'Change request rejected.',
            'alert-type' => 'info',
        ]);
    }

    protected function buildChangingSummary(Invoice $invoice, array $changing): string
    {
        $withChanges = array_filter($changing, fn($c) => !empty($c['has_changes']) && empty($c['error']));
        if (empty($withChanges)) {
            return ($invoice->inv_ref ?? 'Invoice#' . $invoice->id) . ': No changes.';
        }

        $invRef = $invoice->inv_ref ?? 'Invoice#' . $invoice->id;
        $parts = [];
        foreach ($withChanges as $idx => $c) {
            $jobName = trim((string) ($c['job_name'] ?? 'Detail ' . ($idx + 1)));
            $changeList = $this->formatDetailChangesForSummary($c['changes'] ?? []);
            $parts[] = $jobName . ': ' . $changeList;
        }

        $summary = $invRef . ' — ' . count($withChanges) . ' detail(s) | ' . implode(' | ', $parts);
        return strlen($summary) > 500 ? substr($summary, 0, 497) . '…' : $summary;
    }

    /** Field key → readable label */
    protected function getChangeFieldLabel(string $field): string
    {
        $labels = [
            'job_name'        => 'Project name',
            'no_of_sku'       => 'No. of SKU',
            'sku_name'        => 'SKU names',
            'sku_qty1'        => 'Qty Tier 1',
            'sku_qty2'        => 'Qty Tier 2',
            'sku_qty3'        => 'Qty Tier 3',
            'board_id'        => 'Board/Material',
            'all_finishing'   => 'Finishing',
            'color'           => 'Color',
            'special_requirement' => 'Special req',
            'dimension'        => 'Dimension',
            'thickness'        => 'Thickness',
            'ups_service'     => 'Service',
            'time'             => 'Turnaround',
        ];
        return $labels[$field] ?? $field;
    }

    /**
     * Ek detail ki saari changes ko ek short line mein format karein.
     */
    protected function formatDetailChangesForSummary(array $changes): string
    {
        if (empty($changes)) {
            return '—';
        }
        $out = [];
        foreach ($changes as $field => $vals) {
            if (!is_array($vals)) {
                continue;
            }
            $out[] = $this->formatOneChangeForSummary($field, $vals);
        }
        return implode(', ', $out);
    }

    /**
     * Ek change (old/new) ko short readable text.
     */
    protected function formatOneChangeForSummary(string $field, array $vals): string
    {
        $label = $field === 'sku_qty1' && isset($vals['actual_tier'])
            ? 'Qty Tier ' . (int) $vals['actual_tier']
            : $this->getChangeFieldLabel($field);

        if ($field === 'all_finishing') {
            $added = $vals['added'] ?? [];
            $removed = $vals['removed'] ?? [];
            $added = is_array($added) ? $added : [];
            $removed = is_array($removed) ? $removed : [];
            $s = [];
            if (!empty($added)) {
                $s[] = 'added: ' . implode(', ', array_slice($added, 0, 2));
            }
            if (!empty($removed)) {
                $s[] = 'removed: ' . implode(', ', array_slice($removed, 0, 2));
            }
            return $s ? $label . ' (' . implode('; ', $s) . ')' : $label . ' changed';
        }

        $old = $vals['old'] ?? null;
        $new = $vals['new'] ?? null;
        $oldStr = $this->valueToSummaryString($old);
        $newStr = $this->valueToSummaryString($new);
        $max = 20;
        if (strlen($oldStr) > $max) {
            $oldStr = substr($oldStr, 0, $max - 1) . '…';
        }
        if (strlen($newStr) > $max) {
            $newStr = substr($newStr, 0, $max - 1) . '…';
        }
        return $label . ' ' . $oldStr . '→' . $newStr;
    }

    protected function valueToSummaryString($v): string
    {
        if ($v === null || $v === '' || (is_array($v) && empty($v))) {
            return '—';
        }
        if (is_array($v)) {
            $flat = array_map(function ($x) {
                return is_array($x) ? '…' : (string) $x;
            }, array_slice($v, 0, 3));
            return implode(',', $flat) . (count($v) > 3 ? '…' : '');
        }
        return (string) $v;
    }

    /** First element of array or value as-is (for micro/mil request: micro.{$key} = [0 => 100]). */
    protected function firstElement($value)
    {
        if (is_array($value)) {
            $v = reset($value);
            return $v !== false ? $v : null;
        }
        return $value;
    }

    /**
     * Apply changes to detail. For SKU array fields (sku_name, sku_qty1–3) only indices
     * where value actually changed are updated; other fields are full replace when present.
     */
    /**
     * Apply changes to detail (same fields/sync as UsCustomerOrderControllerl storeAndUpdate).
     */
    protected function applyChangesToDetail(UsCustomerOrderLatestDetails $detail, array $newData): void
    {
        if (isset($newData['ups_service'])) {
            $detail->ups_service = $newData['ups_service'];
        }
        if (isset($newData['time'])) {
            $detail->time = $newData['time'];
        }
        if (isset($newData['job_name'])) {
            $detail->job_name = $newData['job_name'];
        }
        if (isset($newData['no_of_sku'])) {
            $detail->no_of_qty = $newData['no_of_sku'];
        }
        if (array_key_exists('sku_name', $newData) && is_array($newData['sku_name'])) {
            $detail->sku_name = json_encode($newData['sku_name']);
        }
        if (isset($newData['sku_qty1']) && is_array($newData['sku_qty1'])) {
            $detail->sku_qty1 = json_encode($newData['sku_qty1']);
        }
        if (isset($newData['sku_qty2']) && is_array($newData['sku_qty2'])) {
            $detail->sku_qty2 = json_encode($newData['sku_qty2']);
        }
        if (isset($newData['sku_qty3']) && is_array($newData['sku_qty3'])) {
            $detail->sku_qty3 = json_encode($newData['sku_qty3']);
        }
        if (isset($newData['board_id'])) {
            $detail->board_id = $newData['board_id'];
        }
        if (array_key_exists('thickness_micro', $newData) && $newData['thickness_micro'] !== null && $newData['thickness_micro'] !== '') {
            $detail->thickness_micro = $newData['thickness_micro'];
        }
        if (array_key_exists('thickness_mil', $newData) && $newData['thickness_mil'] !== null && $newData['thickness_mil'] !== '') {
            $detail->thickness_mil = $newData['thickness_mil'];
        }
        if (array_key_exists('special_requirement', $newData)) {
            $detail->special_requirement = $newData['special_requirement'];
        }
        if (array_key_exists('color', $newData)) {
            $detail->color = is_array($newData['color']) ? json_encode($newData['color']) : $newData['color'];
        }
    

        // dimensions_1dp (order controller jaisa)
        $dimDecoded = $detail->dimension ? json_decode($detail->dimension, true) : null;
        if (is_array($dimDecoded)) {
            $dimensions_1dp = truncatedDimensions($dimDecoded);
            $detail->dimensions_1dp = $dimensions_1dp ? implode(',', $dimensions_1dp) : null;
        }

        $detail->save();

        // same_qty_found (order controller jaisa)
        $same_qty_found = queryDetailQtysMatch($detail->id);
        $detail->same_qty_found = $same_qty_found;
        $detail->save();

        if (array_key_exists('all_finishing', $newData) && is_array($newData['all_finishing'])) {
            $this->syncFinishingToDetailAndTable($detail, $newData['all_finishing']);
        }

        // SkuName sync (order controller jaisa: tier1, tier2, tier3 per sku name)
        if (array_key_exists('sku_name', $newData) && is_array($newData['sku_name'])
            && isset($newData['sku_qty1'], $newData['sku_qty2'], $newData['sku_qty3'])) {
            $this->syncSkuNamesForDetail($detail, $newData['sku_name'], $newData['sku_qty1'], $newData['sku_qty2'], $newData['sku_qty3']);
        }
    }

    /**
     * Sync SkuName records for this detail (UsCustomerOrderControllerl storeAndUpdate jaisa).
     */
    protected function syncSkuNamesForDetail(UsCustomerOrderLatestDetails $detail, array $skuNames, array $tier1, array $tier2, array $tier3): void
    {
        $skuIds = [];
        $count = 1;
        foreach ($skuNames as $key11 => $singleName) {
            $skuName = \App\SkuName::where('name', $singleName)->where('query_detail_id', $detail->id)->first() ?? new \App\SkuName();
            $skuName->query_detail_id = $detail->id;
            $skuName->name = $singleName;
            $skuName->tier1 = $tier1[$key11] ?? 0;
            $skuName->tier2 = $tier2[$key11] ?? 0;
            $skuName->tier3 = $tier3[$key11] ?? 0;
            $skuName->ComponentName = $detail->order_no . '_' . $count;
            $skuName->save();
            $skuIds[] = $skuName->id;
            $count++;
        }
        \App\SkuName::where('query_detail_id', $detail->id)->whereNotIn('id', $skuIds)->delete();
    }

    /**
     * Merge new SKU array into existing: only indices where value changed are updated.
     * Preserves existing values at unchanged indices; new indices from $newArr are appended.
     *
     * @param array $current Current DB values (normalized)
     * @param array $newArr  New values from request
     * @param bool  $numeric Compare as numeric
     * @return array Merged array
     */
    protected function mergeSkuArrayOnlyChanged(array $current, array $newArr, bool $numeric): array
    {
        $newArr = array_values($newArr);
        if (empty($newArr)) {
            return $current;
        }
        $result = array_values($current);
        $maxIdx = max(count($result), count($newArr));
        for ($i = 0; $i < $maxIdx; $i++) {
            $curVal = $result[$i] ?? null;
            $newVal = $newArr[$i] ?? null;
            if ($numeric) {
                $curVal = $curVal !== null && $curVal !== '' ? (float) $curVal : $curVal;
                $newVal = $newVal !== null && $newVal !== '' ? (float) $newVal : $newVal;
            } else {
                $curVal = $curVal === null ? '' : (string) $curVal;
                $newVal = $newVal === null ? '' : (string) $newVal;
            }
            if ($i >= count($result)) {
                $result[] = $newVal;
            } elseif ((string) $curVal !== (string) $newVal) {
                $result[$i] = $newVal;
            }
        }
        return $result;
    }

    /**
     * Sync finishing to latest detail table (first, glass, pasting, extra_finishes, zipper)
     * and to query_detail_finishings with value (order controller jaisa).
     */
    protected function syncFinishingToDetailAndTable(UsCustomerOrderLatestDetails $detail, array $allFinishing): void
    {
        $allFinishing = array_filter($allFinishing);
        $finishingValue = [];
        foreach ($allFinishing as $singlefinish) {
            $explode = explode(' | ', (string) $singlefinish);
            if (count($explode) === 2) {
                $finishingValue[$explode[0]] = $explode[1] ?? '';
            } else {
                $parts = explode(' |', (string) ($explode[0] ?? ''));
                $finishingValue[$parts[0]] = $parts[1] ?? '';
            }
        }
        if (empty($finishingValue)) {
            $detail->first = null;
            $detail->pasting = null;
            $detail->glass = null;
            $detail->extra_finishes = null;
            $detail->zipper = null;
            $detail->hanghole = 0;
            $detail->tear_notch = 0;
            $detail->save();
            QueryDetailFinishing::where('query_detail_id', $detail->id)->delete();
            return;
        }

        $fileType = $detail->type == 1 ? 2 : ($detail->type == 2 ? 1 : $detail->type);
        $finishingIds = FinishingOption::whereIn('name', array_keys($finishingValue))
            ->where('status_active', 1)
            ->where('file_type', $fileType)
            ->pluck('id', 'name')
            ->toArray();
        $finishingGroupByAttributes = FinishingOption::whereIn('name', array_keys($finishingValue))
            ->where('status_active', 1)
            ->where('file_type', $fileType)
            ->get()
            ->groupBy('finishing_attribute')
            ->toArray();
        $finishingGroupByAttributes = array_map(function ($item) {
            return array_column($item, 'name');
        }, $finishingGroupByAttributes);
        $attrSaveColumnNames = FinishingAttribute::whereIn('id', array_keys($finishingGroupByAttributes))
            ->pluck('save_column_name', 'id')
            ->toArray();
        $new_finishes = [];
        foreach ($finishingGroupByAttributes as $attr_id => $finishes) {
            $col = $attrSaveColumnNames[$attr_id] ?? null;
            if ($col) {
                $new_finishes[$col] = array_merge($new_finishes[$col] ?? [], $finishes);
            }
        }

        if (!empty($new_finishes['hanghole'])) {
            if (containsYes($new_finishes['hanghole'])) {
                $detail->hanghole = 1;
                removeYes($new_finishes['hanghole']);
                $detail->hole = $new_finishes['hanghole'][0] ?? null;
            } else {
                $detail->hanghole = 0;
            }
        } else {
            $detail->hanghole = 0;
        }
        if (!empty($new_finishes['tear_notch']) && containsYes($new_finishes['tear_notch'])) {
            $detail->tear_notch = 1;
        } else {
            $detail->tear_notch = 0;
        }

        $detail->first = json_encode($new_finishes['first'] ?? null);
        $detail->pasting = json_encode($new_finishes['pasting'] ?? null);
        $detail->glass = json_encode($new_finishes['glass'] ?? null);
        $detail->extra_finishes = json_encode($new_finishes['extra_finishes'] ?? null);
        $detail->zipper = isset($new_finishes['zipper'][0]) ? $new_finishes['zipper'][0] : null;
        $detail->save();

        QueryDetailFinishing::where('query_detail_id', $detail->id)->whereNotIn('finishing_id', array_values($finishingIds))->delete();
        foreach ($finishingValue as $finishingName => $value) {
            $finishing_id = $finishingIds[$finishingName] ?? null;
            if ($finishing_id) {
                $finishing = QueryDetailFinishing::where('query_detail_id', $detail->id)->where('finishing_id', $finishing_id)->first()
                    ?? new QueryDetailFinishing();
                $finishing->query_detail_id = $detail->id;
                $finishing->finishing_id = $finishing_id;
                $finishing->value = $value;
                $finishing->save();
            }
        }
    }

    /**
     * Removed list mein ye finishing names ignore hon — change nahi count hon.
     */
    protected function getIgnoredRemovedFinishingNames(): array
    {
        return ['CIP Printing', 'Die Making', 'Striping'];
    }

    /**
     * Finishing IDs se names resolve karein — update flow mein hamesha name hi use hon.
     */
    protected function getFinishingNamesByIds(array $ids): array
    {
        $ids = array_filter(array_map('intval', $ids));
        if (empty($ids)) {
            return [];
        }
        return FinishingOption::whereIn('id', $ids)->pluck('name')->values()->toArray();
    }

    /**
     * Request array ko normalize karein (string/int) taake DB value se sahi compare ho.
     */
    protected function normalizeRequestArray($arr, $numeric = false): array
    {
        if (!is_array($arr)) {
            return [];
        }
        $out = [];
        foreach ($arr as $v) {
            if ($numeric) {
                $out[] = is_numeric($v) ? (float) $v : $v;
            } else {
                $out[] = $v === null || $v === '' ? '' : (string) $v;
            }
        }
        return $out;
    }

    /**
     * Detail ki existing values aur new data se actual changes nikaalte hain.
     * $invoiceTier = jis tier par invoice bani hai (1/2/3), sirf usi tier ki sku_qty check hoti hai.
     */
    protected function getDetailChanges(UsCustomerOrderLatestDetails $detail, array $newData, int $invoiceTier = 1): array
    {
        $invoiceTier = $invoiceTier >= 1 && $invoiceTier <= 3 ? $invoiceTier : 1;
        $oldTime = $detail->shipmentService ? $detail->shipmentService->time : null;
        $oldSkuName = $this->normalizeDbJsonArray($detail->sku_name, false);
        $oldSkuQty1 = $this->normalizeDbJsonArray($detail->sku_qty1, true);
        $oldSkuQty2 = $this->normalizeDbJsonArray($detail->sku_qty2, true);
        $oldSkuQty3 = $this->normalizeDbJsonArray($detail->sku_qty3, true);
        $oldAllFinishingNames = $detail->all_finishing
            ->pluck('finish_name.name')
            ->filter()
            ->values()
            ->sort()
            ->values()
            ->toArray();
        $oldColor = $this->normalizeDbJsonArray($detail->color ?? '[]', false);
        $oldDimension = $this->normalizeDbJsonArray($detail->dimension ?? '[]', true);

        $changes = [];

        if ((string) $detail->ups_service !== (string) ($newData['ups_service'] ?? '')) {
            $changes['ups_service'] = ['old' => $detail->ups_service, 'new' => $newData['ups_service']];
        }
        if ((string) $oldTime !== (string) ($newData['time'] ?? '')) {
            $changes['time'] = ['old' => $oldTime, 'new' => $newData['time']];
        }
        if (trim((string) ($detail->job_name ?? '')) !== trim((string) ($newData['job_name'] ?? ''))) {
            $changes['job_name'] = ['old' => $detail->job_name, 'new' => $newData['job_name']];
        }
        if ((int) $detail->no_of_qty !== (int) ($newData['no_of_sku'] ?? 0)) {
            $changes['no_of_sku'] = ['old' => $detail->no_of_qty, 'new' => $newData['no_of_sku']];
        }
        if (($this->arrayValuesEqual($oldSkuName, $newData['sku_name'] ?? [])) === false) {
            $changes['sku_name'] = ['old' => $oldSkuName, 'new' => $newData['sku_name'] ?? []];
        }
        // Request hamesha tier 1 (sku_qty1) ke under aati hai; hum khud detect karke actual_tier set karte hain (kaunsi tier change hui)
        $oldSkuQtyByTier = [1 => $oldSkuQty1, 2 => $oldSkuQty2, 3 => $oldSkuQty3];
        $newSkuQtyByTier = [1 => $newData['sku_qty1'] ?? [], 2 => $newData['sku_qty2'] ?? [], 3 => $newData['sku_qty3'] ?? []];
        $actualTier = null;
        foreach ([1, 2, 3] as $tier) {
            if ($this->arrayValuesEqual($oldSkuQtyByTier[$tier], $newSkuQtyByTier[$tier]) === false) {
                $actualTier = $tier;
                break;
            }
        }
        if ($actualTier !== null) {
            $changes['sku_qty1'] = [
                'old'         => $oldSkuQtyByTier[$actualTier],
                'new'         => $newSkuQtyByTier[$actualTier],
                'actual_tier' => $actualTier,
            ];
        }
        if ((string) ($detail->board_id ?? '') !== (string) ($newData['board_id'] ?? '')) {
            $changes['board_id'] = ['old' => $detail->board_id, 'new' => $newData['board_id']];
        }
        $oldMicro = $detail->thickness_micro !== null && $detail->thickness_micro !== '' ? (string) $detail->thickness_micro : null;
        $oldMil   = $detail->thickness_mil !== null && $detail->thickness_mil !== '' ? (string) $detail->thickness_mil : null;
        $newMicro = isset($newData['thickness_micro']) && $newData['thickness_micro'] !== null && $newData['thickness_micro'] !== '' ? (string) $newData['thickness_micro'] : null;
        $newMil   = isset($newData['thickness_mil']) && $newData['thickness_mil'] !== null && $newData['thickness_mil'] !== '' ? (string) $newData['thickness_mil'] : null;
        if ($oldMicro !== $newMicro || $oldMil !== $newMil) {
            $oldThicknessStr = $oldMicro !== null ? $oldMicro . ' µm' . ($oldMil !== null ? ' (' . $oldMil . ' mil)' : '') : '—';
            $newThicknessStr = $newMicro !== null ? $newMicro . ' µm' . ($newMil !== null ? ' (' . $newMil . ' mil)' : '') : '—';
            if ($oldThicknessStr !== $newThicknessStr) {
                $changes['thickness'] = ['old' => $oldThicknessStr, 'new' => $newThicknessStr];
            }
        }
        $newAllFinishingNames = $newData['all_finishing'] ?? [];
        $oldFinishingNamesSorted = $oldAllFinishingNames;
        sort($oldFinishingNamesSorted);
        $newFinishingNamesSorted = $newAllFinishingNames;
        sort($newFinishingNamesSorted);
        if ($this->arrayValuesEqual($oldFinishingNamesSorted, $newFinishingNamesSorted) === false) {
            $added   = array_values(array_diff($newAllFinishingNames, $oldAllFinishingNames));
            $removed = array_values(array_diff($oldAllFinishingNames, $newAllFinishingNames));
            $removed = array_values(array_diff($removed, $this->getIgnoredRemovedFinishingNames()));
            if (!empty($added) || !empty($removed)) {
                $changes['all_finishing'] = [
                    'added'   => $added,
                    'removed' => $removed,
                    'old'     => $oldAllFinishingNames,
                    'new'     => $newAllFinishingNames,
                ];
            }
        }
        $newColor = $newData['color'] ?? [];
        $oldColorFiltered = $this->arrayFilterEmpty($oldColor);
        $newColorFiltered = $this->arrayFilterEmpty($newColor);
        if ($this->arrayValuesEqual($oldColorFiltered, $newColorFiltered) === false) {
            $changes['color'] = ['old' => $oldColor, 'new' => $newColor];
        }
        if (trim((string) ($detail->special_requirement ?? '')) !== trim((string) ($newData['special_requirement'] ?? ''))) {
            $changes['special_requirement'] = ['old' => $detail->special_requirement, 'new' => $newData['special_requirement']];
        }
        if (!empty($newData['dimensionall']) && $this->arrayValuesEqual($oldDimension, $newData['dimensionall']) === false) {
            $changes['dimension'] = ['old' => $oldDimension, 'new' => $newData['dimensionall']];
        }

        return $changes;
    }

    protected function normalizeDbJsonArray($json, bool $numeric): array
    {
        $arr = is_string($json) ? json_decode($json, true) : $json;
        if (!is_array($arr)) {
            return [];
        }
        $out = [];
        foreach (array_values($arr) as $v) {
            if ($numeric) {
                $out[] = is_numeric($v) ? (float) $v : $v;
            } else {
                $out[] = $v === null || $v === '' ? '' : (string) $v;
            }
        }
        return $out;
    }

    /**
     * Array se empty string / null hata kar compare ke liye use karein (e.g. color).
     */
    protected function arrayFilterEmpty(array $arr): array
    {
        return array_values(array_filter($arr, function ($v) {
            return trim((string) $v) !== '';
        }));
    }

    /**
     * Don arrays value-by-value equal hain (order matter) — type normalize ke baad.
     */
    protected function arrayValuesEqual(array $a, array $b): bool
    {
        $a = array_values($a);
        $b = array_values($b);
        if (count($a) !== count($b)) {
            return false;
        }
        foreach ($a as $i => $v) {
            $vb = $b[$i] ?? null;
            if ($v != $vb) {
                return false;
            }
        }
        return true;
    }
}
