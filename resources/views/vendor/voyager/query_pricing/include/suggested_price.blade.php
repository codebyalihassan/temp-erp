@if($order_detail->type == 6 || $order_detail->type == 7 || $order_detail->type == 8 || $order_detail->type == 9 || $order_detail->type == 10)

@else
    @php
        $wps_check1 = \App\Models\BasePrice::where('base_price_name', 'shipment_cost')
            ->where('type', $order_detail->type)
            ->where('from', '<=', $order_detail->wps[0])
            ->where('to', '>=', $order_detail->wps[0])
            ->first();

        $wps_check2 = \App\Models\BasePrice::where('base_price_name', 'shipment_cost')
            ->where('type', $order_detail->type)
            ->where('from', '<=', $order_detail->wps[1])
            ->where('to', '>=', $order_detail->wps[1])
            ->first();

        $wps_check3 = \App\Models\BasePrice::where('base_price_name', 'shipment_cost')
            ->where('type', $order_detail->type)
            ->where('from', '<=', $order_detail->wps[2])
            ->where('to', '>=', $order_detail->wps[2])
            ->first();

        $suggest_rate1 = [];
        $suggest_rate2 = [];
        $suggest_rate3 = [];
        $suggest_rate11 = [];
        $suggest_rate12 = [];
        $suggest_rate13 = [];

        if (@$rate_suggest) {
            usort($rate_suggest, function($a, $b) {
                $weightComparison = $b['weight'] <=> $a['weight'];
                if ($weightComparison === 0) {
                    return $b['price'] <=> $a['price'];
                }
                return $weightComparison;
            });

            foreach ($rate_suggest as $rate_single) {
                if ($rate_single['type'] == $order_detail->type) {
                    if ($wps_check1->from <= $rate_single['weight'] && $wps_check1->to >= $rate_single['weight']) {
                        $suggest_rate1[$rate_single['weight']] = round($rate_single['price'], 3);
                        if (@$rate_single['customer_id'] == @$order_taking->customer_id) {
                            $suggest_rate11[$rate_single['weight']] = "skyblue";
                        }
                    }

                    if ($wps_check2->from <= $rate_single['weight'] && $wps_check2->to >= $rate_single['weight']) {
                        if (@$rate_single['customer_id'] == @$order_taking->customer_id) {
                            $suggest_rate12[$rate_single['weight']] = "skyblue";
                        }
                        $suggest_rate2[$rate_single['weight']] = round($rate_single['price'], 3);
                    }

                    if ($wps_check3->from <= $rate_single['weight'] && $wps_check3->to >= $rate_single['weight']) {
                        if (@$rate_single['customer_id'] == @$order_taking->customer_id) {
                            $suggest_rate13[$rate_single['weight']] = "skyblue";
                        }
                        $suggest_rate3[$rate_single['weight']] = round($rate_single['price'], 3);
                    }
                }
            }
        }
    @endphp
@endif
