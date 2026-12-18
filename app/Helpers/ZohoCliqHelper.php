<?php

use App\Services\Zoho\ZohoAuthService;

if (!function_exists('zohoCliqSendTextMessage')) {
    function zohoCliqSendTextMessage($email, $message)
    {
        // ddWithUserId(43, $email, $message);
        $ignoreEmails = [];
        if (isDomainLive() && !in_array($email, $ignoreEmails)) {
            $postData = [
                'email' => $email,
                'message' => $message,
            ];
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => "https://zoho-chat-node-t3qv.vercel.app/api/send-message",
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($postData), // JSON encoded body
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Content-Length: ' . strlen(json_encode($postData)),
                ],
                CURLOPT_TIMEOUT => 1,
            ]);
            // if (checkUserRoles('developer')) {
            //     $response = curl_exec($ch);
            //     ddWithUserId(43, json_decode($response));
            //     curl_close($ch);
            // } else {
                curl_exec($ch);
                curl_close($ch);
            // }
        }
    }
}

if (!function_exists('zohoCliqSendTextMessageInChannel')) {
    function zohoCliqSendTextMessageInChannel($channelId, $message, $optionalParams = [])
    {
        if (isDomainLive()) {
            $postData = array_merge([
                'channelId' => $channelId,
                'message' => $message,
            ], $optionalParams);
            $jsonData = json_encode($postData);
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => 'https://zoho-chat-node-t3qv.vercel.app/api/send-channel-message',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 1,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $jsonData,
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json'
                ),
            ));
            curl_exec($curl);
            curl_close($curl);
            // return $curl;
        }
    }
}


if (!function_exists('notifyOnFileAttach')) {
    function notifyOnFileAttach($pdf)
    {
        if (isDomainLive()) {
            $zohoAuthService = new ZohoAuthService();
            $getToken = $zohoAuthService->getAccessToken()["token"];
            $pdfName = str_replace(' ', '_', $pdf->name);
            $fileName = $pdfName . '.pdf';
            $comment = '🎨 Here is the final design of ' . $pdf->name . ' for ' . $pdf->customer->company_name . ', with serial number ' . $pdf->serial . ', designed by ' . $pdf->designer->name . '.';
            sendFirebasePdfToCliq($pdf->file, $fileName, $comment, $pdf->sale->email, $getToken);
        }
    }
}



if (!function_exists("sendDesignAssignedMessages")) {
    function sendDesignAssignedMessages($pdf)
    {
        $saleRep = @$pdf->sale->name;
        $customerName = @$pdf->customer->name;
        $email = @$pdf->designer->email;
        $jobName = $pdf->name;
        if ($email) {
            $order = $pdf->usCustomerOrder;
            if ($order) {
                $orderNo = $order->order_ref;
                $message = "Artwork Assigned\nOrderNo: $orderNo\nJob Name: $jobName\nSale Representative: $saleRep\nCustomer: $customerName";
            } else {
                if ($pdf->design_type == "Design_Manual") {
                    $message = "Design Assigned\nJob Name: $jobName\nSale Representative: $saleRep\nCustomer: $customerName";
                } else {
                    $message = "";
                }
            }
            if ($message != "") {
                \Log::info("Sending Design to Designer: " . $email);
                zohoCliqSendTextMessage($email, $message);
            }
        }
    }
}

if (!function_exists('sendCliqNotificationToDesigner')) {
    function sendCliqNotificationToDesigner($order_ref)
    {
        $message = "*\n*\nImages Pending for Approval\nQueryNo: $order_ref\nPlease check the query and approve the images\n*\n*";
        foreach (dielineSuperVisorEmails() as $email) {
            zohoCliqSendTextMessage($email, $message);
        }
    }
}
