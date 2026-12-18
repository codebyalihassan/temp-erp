<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Pdf;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function data(Request $request)
    {
        $link = $request->link;
        $token = $request->token;
        $admin = $request->admin;
        $ap_status = $request->ap;


        $token = $token / 66;
        $numberString = (string)$token;
        $id = substr($numberString, 4, -4);
        $pdf = Pdf::find($id);
        if ($pdf->ap_status < 2) {

            $pdf = Pdf::find($id);
            $pdf->server_source_file = $link;
            $pdf->save();
        }
        return back();

    }


    public function uploadDieline(Request $request)
    {

        $link = $request->link;
        $token = $request->token;
        $admin = $request->admin;
        $ap_status = $request->ap;
        $user_id = $request->user_id;


        $token = $token / 66;
        $numberString = (string)$token;
        $id = substr($numberString, 4, -4);
        $pdf = Pdf::find($id);
        if ($pdf->ap_status < 2) {
            $pdf->server_source_file = $link;
            $pdf->save();
        }
        if ($pdf) {
            $audit = \App\Audit::where('auditable_type', 'App\Pdf')
                ->where('auditable_id', $id)
                ->orderBy('id', 'DESC')
                ->first();
            $audit->user_type = 'App\Models\User';
            $audit->user_id = $user_id;
            $audit->save();


            $response = [
                'code' => 200
            ];

            header('Content-Type: application/json');
            echo json_encode($response);
        } else {
            http_response_code(500);
        }

    }

    public function updateNFCFile(Request $request)
    {

        $link = $request->link;
        $token = $request->token;
        $admin = $request->admin;
        $ap_status = $request->ap;
        $user_id = $request->user_id;


        $token = $token / 66;
        $numberString = (string)$token;
        $id = substr($numberString, 4, -4);
        $pdf = Pdf::with("usCustomerOrder")->find($id);
        if (!$pdf || !$pdf->usCustomerOrder) {
            http_response_code(500);
        }
        if($link && $link!= "" ){
            $link = json_decode($link);
            if($link && is_array($link) && isset($link[0])){
                $usCustomerOrder = $pdf->usCustomerOrder;
                $usCustomerOrder->nfc_file = $link[0];
                $usCustomerOrder->save();
                $audit = \App\Audit::where('auditable_type', 'App\Models\UsCustomerOrder')
                    ->where('auditable_id', $pdf->usCustomerOrder->id)
                    ->orderBy('id', 'DESC')
                    ->first();
                $audit->user_type = 'App\Models\User';
                $audit->user_id = $user_id;
                $audit->save();


                $response = [
                    'code' => 200
                ];

                header('Content-Type: application/json');
                echo json_encode($response);
            }
        }


    }


    public function checkFile(Request $request)
    {

        $token = $request->token;

        $token = $token / 66;
        $numberString = (string)$token;
        $id = substr($numberString, 4, -4);

        $pdf = Pdf::find($id);
        if(!$pdf){
            return ["id"=>$id,"token"=>$request->token];
        }
        $invoice_id = @$pdf->invoice_id;
        $designer = @$pdf->designer->name;
        $customer = @$pdf->customer->company_name;
        $job_name = @$pdf->name;
        $rep = @$pdf->sale->name;
        $data = [
            'file' => @$pdf->server_source_file == null ? 0 : 1,
            'status' => $pdf->ap_status,
            'invoice_id' => $invoice_id,
            'designer' => $designer,
            'job_name' => $job_name,
            'customer' => $customer,
            'rep' => $rep

        ];

        return $data;


    }

    public function checkNFCFileStatus(Request $request)
    {


        $token = $request->token;

        $token = $token / 66;
        $numberString = (string)$token;
        $id = substr($numberString, 4, -4);

        $pdf = Pdf::with("usCustomerOrder")->find($id);
        if (!$pdf || !$pdf->usCustomerOrder) {
            return ["status" => "error", "message" => "Order Not Found"];
        }
        $invoice_id = @$pdf->invoice_id;
        $designer = @$pdf->designer->name;
        $customer = @$pdf->customer->company_name;
        $job_name = @$pdf->name;
        $rep = @$pdf->sale->name;
        $data = [
            'file' => $pdf->usCustomerOrder->nfc_file == null ? 0 : 1,
            'status' => $pdf->ap_status,
            'invoice_id' => $invoice_id,
            'designer' => $designer,
            'job_name' => $job_name,
            'customer' => $customer,
            'rep' => $rep,
            'order_no' => $pdf->usCustomerOrder->order_ref,

        ];
        return ["status" => "success", "data" => $data];
    }
}
