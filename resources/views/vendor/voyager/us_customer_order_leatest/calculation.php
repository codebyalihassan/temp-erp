<?php

$wps = $detail->wps ?? [0, 0, 0];
$wps = updateKeysForTiers($wps);
$orderNo = $detail->order_no;
$isQuoteCreated = $order_taking->status_order > 3;
$startUpCharges = updateKeysForTiers($detail->startup_charges,"startup");
$shipmentCostUnit = updateKeysForTiers($detail->ship_cost);
$calculatedUnitPrice = updateKeysForTiers($detail->unit_price);
if ($isQuoteReversed) {
    $suggestedUnitPrice = $detail->actual_suggested_price;
    $calculatedPriceOfLastQuote = $detail->actual_calculated_price;
}else{
    $suggestedUnitPrice = $calculatedUnitPrice;
}
$productCostUnit = $colorsOfCalculatedPrice = $finalCost = $totalPrice = $totalQty = [];
$suggestions = $detail->other_suggestions ?? [1=>[],2=>[],3=>[]];
for ($i = 1; $i <= 3; $i++) {
    $totalQty[$i] = $detail->sku_all->sum("tier" . $i);

    $productCostUnit[$i] = $calculatedUnitPrice[$i] - $shipmentCostUnit[$i] - $startUpCharges[$i];

    $colorsOfCalculatedPrice[$i] = "black";
    if ($isQuoteReversed) {
        if ($calculatedPriceOfLastQuote[$i] > $calculatedUnitPrice[$i]) {
            $colorsOfCalculatedPrice[$i] = "green";
        } elseif ($calculatedPriceOfLastQuote[$i] < $calculatedUnitPrice[$i]) {
            $colorsOfCalculatedPrice[$i] = "red";
        }
    }
    $totalPrice[$i] = round($suggestedUnitPrice[$i] * $totalQty[$i], 3);

    $finalCost[$i] = $wps[$i] ? (int)($totalPrice[$i] / $wps[$i]) : 0;
}

