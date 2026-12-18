<?php
$isCommercial = $query->is_commercial;

$havePlans = (bool)$query->plans_count;
$maxid = 3180;
$queryId = $query->id;

$pass = 0;
if ($queryId >= $maxid) {
    $pass = 1;
}
$queryType = @$query->order_Detail->first()->type;
$queryType = $queryType == 1 ? 2 : ($queryType == 2 ? 1 : $queryType);
$fileType = @$fileTypeNames[$queryType] ?? null;

$queryStatusOrder = $query->status_order;
$breadPrefix = $isCommercial ? "commercial-orders" : "us-customer-order-latests";
$mobileOrWeb = $isMobile ? 'mobile' : 'web';
$pricingUrl = $isCommercial ? "$queryId/calculate-price" : "calculate_price/$mobileOrWeb/$queryId/edit";
$pricingUrl = "admin/$breadPrefix/$pricingUrl";

$column = $isCommercial ? "project_name" : "job_name";
$jobName = implode(", ", $query->order_Detail->pluck($column)->toArray());
$jobName = strlen($jobName) > 15 ? substr($jobName, 0, 11) . "..." : $jobName;

$products = "";
foreach ($query->order_Detail as $detail) {
    $products .= "<br>".@$detail->usOrderdelImg->img_name;
}
$jobName = $jobName.$products;
$queryProcessingStatus = $query->processing === 1 ? "Processing" : ($query->processing === 2 ? "Dieline Mistake" : ($query->processing === 3 ? "Complete" : ""));
$isProcessingComplete = $query->processing === 3;

$commentRows = $query->relationLoaded('revision_comments') ? $query->revision_comments : collect();
$authCommentUserId = (int) auth()->id();
$unreedComments = 0;
foreach ($commentRows as $commentRow) {
    $commentRead = (int) ($commentRow->user_id ?? 0) === $authCommentUserId;
    if (!$commentRead) {
        $readUsers = json_decode($commentRow->read_users ?? '[]', true);
        $commentRead = is_array($readUsers) && in_array($authCommentUserId, $readUsers, false);
    }
    if (!$commentRead) {
        $unreedComments++;
    }
}
$hasComments = $commentRows->isNotEmpty();

$hasRecordAccess = hasRecordEditAccess(
    $query->sale_representative_id,
    optional($query->customer)
);

