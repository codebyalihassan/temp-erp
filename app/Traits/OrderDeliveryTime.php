<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

trait OrderDeliveryTime
{
    use CalculateTimeDuration;

    protected function estimateDeliveryTime($order_id): array
    {
        $order = DB::table('us_customer_order')->select('pdf_id')->where('id', $order_id)->first();
        $approveTime = DB::table('audits')
            ->select('created_at')
            ->where('auditable_id', $order->pdf_id)
            ->where('auditable_type', 'App\Pdf')
            ->whereJsonContains('new_values', ['status' => 1])
            ->orderBy('id', 'DESC')
            ->first();
        if ($approveTime) {
            $startDate = strtotime($approveTime->created_at);
            $packing_list_table = DB::table('us_order_packing_lists');
            $query = (clone $packing_list_table)
                ->select(
                    'us_order_packing_lists.id',
                    DB::raw('COUNT(us_shipment_tracking.id) as us_shipment_count'),
                    DB::raw('SUM(us_shipment_tracking.status) as us_shipment_sum_status')
                )
                ->tap(fn ($q) => applyShipmentTrackingPackingJoin($q, 'us_order_packing_lists.id', 'us_shipment_tracking', 'left'))
                ->where('us_order_packing_lists.inv_status', 1)
                ->where('us_order_packing_lists.order_id', 'like', "%$order_id%")
                ->groupBy('us_order_packing_lists.id')
                ->get();

            $count = 0;
            $status = 0;
            $ids = [];
            foreach ($query as $result) {
                $ids[] = $result->id;
                $count += 3 * $result->us_shipment_count;
                $status += (int)$result->us_shipment_sum_status;
            }
            if ($status === $count) {
                $packing_lists = (clone $packing_list_table)
                    ->select('us_shipment_tracking.json')
                    ->tap(fn ($q) => applyShipmentTrackingPackingJoin($q, 'us_order_packing_lists.id', 'us_shipment_tracking', 'left'))
                    ->whereIn('us_order_packing_lists.id', $ids)
                    ->get();
                $dates = [];
                foreach ($packing_lists as $packing_list) {
                    $json = json_decode($packing_list->json);

                    if ($json) {
                        $dates[] = strtotime($json->delivery_date);
                    }
                }
                if ($dates) {
                    $endDate = max($dates);
                    $days = $timeDifferenceInSeconds = 0;
                    $currentDate = $startDate;
                    while ($currentDate < $endDate) {
                        if (date('N', $currentDate) < 6) {
                            $days++;
                            $nextDay = $currentDate + 86400;
                            if ($nextDay < $endDate) {
                                $diff = 86400;
                            } else {
                                $diff = $endDate - $currentDate;
                            }
                            $timeDifferenceInSeconds += $diff;
                        }
                        $currentDate = strtotime('+1 day', $currentDate);
                    }
                    $string = $days > 1 ? 'days' : 'day';
                    return ['status' => true, 'data' => "$days $string", 'timeInSeconds' => $timeDifferenceInSeconds];
                } else {
                    return ['status' => false, 'data' => 'Order is Not Delivered Now'];
                }
            } else {
                return ['status' => false, 'data' => 'Order is Not Delivered Now'];
            }
        } else {
            return ['status' => false, 'data' => 'Order Not Approved'];
        }
    }
}
