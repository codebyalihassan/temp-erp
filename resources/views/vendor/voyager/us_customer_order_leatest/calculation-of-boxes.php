<?php

$wps = $detail->wps ?? [0, 0, 0];
$wps = updateKeysForTiers($wps);
$orderNo = $detail->order_no;
$plans = $suggestions = [];
$detailSuggestions = $detail->suggestions;
$customer_id = $order_taking->customer_id;
$isQuoteCreated = $order_taking->status_order > 3;

foreach ($order_taking->plans as $plan) {
    $plans[] = [
        "id" => $plan->id,
        "tier" => $plan->tier,
        "plan_method" => $plan->plan_method,
    ];
}
$planCalculation = updatePlans($order_taking->calculate);

$best = $order_taking->best;
$bestPlans = $best["bestPlans"];
$allPlanNames = array_keys($planCalculation);



if (!@$planNames) {
    if($isQuoteReversed){
        if($detail->plans){
            $previousQuotePlans = json_decode($detail->plans);


            if(is_array($previousQuotePlans)){
                $planNames = $previousQuotePlans;
            }else{
                $planNames = ["best", "best", "best"];
            }
        }
    }else{
        $planNames = ["best", "best", "best"];
    }
}
for ($i = 1; $i <= 3; $i++) {
    $disable = false;
    $planName = $planNames[$i - 1];
    if ($planName == "best") {
        $planName = $bestPlans[$i];
        if (!is_string($planName)) {
            $planName = $planName[$orderNo];
        }
    }
    $planDetailSingle = $planCalculation[$planName][$i];

    $planId = $planDetailSingle["id"];
    $planType = checkPlanType($planName);
    if ($planType == "individual") {
        $calculationOfPlan[$i] = $planDetailSingle["individual"][$orderNo];
    } else {
        if ($isFirstDetail) {
            $disable = true;
        }
        $calculationOfPlan[$i] = $planDetailSingle["all"]["details"][$orderNo];
    }

    $totalQty[$i] = $detail->sku_all->sum("tier" . $i);

    $singleTierSug = @$detailSuggestions[$i-1] ?? [];
    $updatedSug = [];
    foreach($singleTierSug as $sug){
        $updatedSug[] = [
            "weight"=>$sug["wps"],
            "price"=>$sug["price_per_kg"],
            "unit_price"=>$sug["unit_cost"],
            "color"=>$customer_id == $sug["customer_id"] ? "skyblue" : "#f5eeed",
        ];
    }
    $suggestions[$i] = $updatedSug;
}
$totalQty = ["",1000,1000,1000];

$oldSuggested = json_decode($detail->old_suggested);
$quoteCreatedAudits = $detail->audits_after_last_quote_created;
$suggestedPriceOfLastQuote = $calculatedPriceOfLastQuote = [];
if ($isQuoteReversed) {
    $suggestedPriceOfLastQuote = $detail->actual_suggested_price;
    $calculatedPriceOfLastQuote = $detail->actual_calculated_price;
}

$finishes = $detail->all_finishing_name->pluck("name")->toArray();
$finishes = array_map('strtolower', $finishes);

$isFoam = array_filter($finishes, function ($item) {
    return strpos($item, "foam") !== false;
});
$isBlister = array_filter($finishes, function ($item) {
    return strpos($item, "blister") !== false;
});

$extraPrices = [0, 0, 0];
if (!$isFoam || $isBlister) {
    $_extraPrices = json_decode($detail->extra_prices);
    if (is_array($_extraPrices) && count($_extraPrices) == 3) {
        $extraPrices = $_extraPrices;
    }
}
$extraPrices = updateKeysForTiers($extraPrices);
$totalShipmentCost = $shipmentCostUnit = $shipmentCostKG =
$totalProductCost = $productCostUnit = $productCostKG =
$totalUnitPrice = $premiumPercentage = $premiumAmount =
$calculatedUnitPrice = $suggestedUnitPrice = $colorsOfCalculatedPrice = $finalCost = $totalPrice =
$oldSuggestedPrice = $oldFinalCost = $oldTotalPrice = [];
//dd($totalQty);
for ($i = 1; $i <= 3; $i++) {


    $totalShipmentCost[$i] = round($calculationOfPlan[$i]["shipment"], 3);
    $shipmentCostUnit[$i] = round($calculationOfPlan[$i]["shipment"] / $totalQty[$i], 3);
    $shipmentCostKG[$i] = round($calculationOfPlan[$i]["shipment"] / $wps[$i], 3);

    $totalProductCost[$i] = round($calculationOfPlan[$i]["total"], 3);
    $productCostUnit[$i] = round($calculationOfPlan[$i]["total"] / $totalQty[$i], 3);
    $productCostKG[$i] = round($calculationOfPlan[$i]["total"] / $wps[$i], 3);

    $totalUnitPrice[$i] = round($shipmentCostUnit[$i] + $productCostUnit[$i], 3);
    $totalCost = $totalUnitPrice[$i] * $totalQty[$i];
    $percentage = getPercentageOfPrice($totalCost);
//            dd($percentage,$totalQty[$i]);
    $total = getPercentagePrice($totalCost, $percentage);

    $premiumPercentage[$i] = "$percentage %";
    $premiumAmount[$i] = round($total - $totalCost, 3);

    $calculatedPrice = round(($total / $totalQty[$i]) + $extraPrices[$i], 3);

    $calculatedUnitPrice[$i] = $calculatedPrice;

    $colorsOfCalculatedPrice[$i] = "black";
    if ($isQuoteReversed) {
        if ($calculatedPriceOfLastQuote[$i] > $calculatedUnitPrice[$i]) {
            $colorsOfCalculatedPrice[$i] = "green";
        } elseif ($calculatedPriceOfLastQuote[$i] < $calculatedUnitPrice[$i]) {
            $colorsOfCalculatedPrice[$i] = "red";
        }
    }

    if ($isQuoteReversed) {
        $suggestedUnitPrice[$i] = $suggestedPriceOfLastQuote[$i];
    } else {
        $suggestedUnitPrice[$i] = $calculatedPrice;
    }

    $totalPrice[$i] = round($suggestedUnitPrice[$i] * $totalQty[$i], 3);

    $finalCost[$i] = (int)($totalPrice[$i] / $wps[$i]);

    //Old

    $columnKeyName = "unit_cost$i";
    if ($order_taking->status_order > 3) {
        $oldPrice = $oldSuggested ? $oldSuggested[$i - 1] : 0;
    } else {
        if ($detail->plans) {
            $oldPrice = $oldSuggested ? $oldSuggested[$i - 1] : 0;
        } else {
            $oldPrice = @$order_detail["unit_cost$i"] ?? (@$order_detail["unit_price$i"] ?? 0);
        }
    }
    $oldSuggestedPrice[$i] = $oldPrice;
    $oldTotalPrice[$i] = $oldSuggestedPrice[$i] * $totalQty[$i];
    $oldFinalCost[$i] = (int)($oldTotalPrice[$i] / $wps[$i]);
}
