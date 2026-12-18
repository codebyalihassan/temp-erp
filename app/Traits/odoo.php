<?php


namespace App\Traits;

use App\ActivityLog;
use App\CountrySource;
use App\DhlFuelSubcharge;
use App\FinishingOption;
use App\FixCharge;
use App\HpIndigoPricing;
use App\Http\Controllers\UsCustomers\UsCustomerOrderLatest;
use App\Models\Customer;
use App\Models\FileType;
use App\Models\NewBasePrice;
use App\Models\PaymentTransaction;
use App\Models\UpsShipmentCost;
use App\Models\UsCustomerInvoice;
use App\Models\BasePrice;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsOrderPackingList;
use App\OdooIssue;
use App\PendingApproval;
use App\PerSkuCharge;
use App\PressSize;
use App\ProjectCalculation;
use App\QueryShipmentCost;
use App\Services\Odoo\AccountMoveService;
use App\Services\Odoo\OdooAccountMoveService;
use App\UpsFuelSubcharge;
use App\UpsShipmentService;
use App\UserUser;
use App\UsOrderPackingListOrder;
use App\VendorInvoice;
use App\XmlLayout;
use App\XmlPlacedObject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait odoo
{


    protected function generate_line_ids($order,$details, $product_id): array
    {
//        dd($order);
        $invoice_line_ids = [];
        $quantity=array_sum(json_decode($order->sku_qty));
            $name = $details->detail;
            $invoice_line_ids[] = [0, 0, ['product_id' => $product_id, 'name' => $name, 'quantity' => $quantity, 'price_unit' => 0]];

        return $invoice_line_ids;
    }
    protected function sendInvoicesInOdoo($id)
    {

        $odoo_id = 9085;
        $order = UsCustomerOrder::find($id);
        $user = Auth::user();

        $product_id = 11125; #Others
        if ($order) {
            if ($order->type == 1) {
                $product_id = 10;  #Mylar Bags
            } elseif ($order->type == 2) {
                $product_id = 47; #Folding Carton
            } else {
                $detail = json_decode($order->order_takingDetail[0]->invoice_detail->json);
                if ($detail->type == 2) {
                    $product_id = 10; #Mylar Bags
                    if($order->country==2){
                        $odoo_id=8599;

                    }
                } elseif ($detail->type == 1) {
                    $product_id = 47; #Folding Carton
                } elseif ($detail->type == 3) {
                    $product_id = 12; #Labels & Stickers
                } elseif ($detail->type == 4) {
                    $product_id = 13; #Rigid Boxes
                }
            }
        }
        $invoicedetail=$order->order_takingDetail[0]->invoice_detail;
        if ($product_id) {
            return $this->vendorInvoiceInICBC($order,$invoicedetail, $product_id, $odoo_id);
        }
    }
    protected function vendorInvoiceInICBC($order,$invoicedetail, $product_id, $odooVendorId = null)
    {
        // dump($order);
        $packing_list_order_ids=UsOrderPackingListOrder::where('order_id',$order->id)->pluck('packing_list_id')->toArray();
        // dd($packing_list_order_ids);
        $usorderpakinglist=UsOrderPackingList::with('us_shipment')->wherein('id',$packing_list_order_ids)->get();
        $trackingNumbers = $usorderpakinglist->map(function($item) {
            return optional($item->us_shipment->first())->tracking_number;
        })->filter()->implode(', ');



    //    dd($packing_list_order_ids,$trackingNumbers);

        $line_ids = $this->generate_line_ids($order,$invoicedetail, $product_id);
        $date = date('Y-m-d', strtotime($order->job_date));
        $ref = @$order->order_ref;
        $data = $this->generate_odoo_data($order,$trackingNumbers,$ref, $odooVendorId, 'in_invoice', 7, 180, $date, $line_ids);
        return $this->send_to_odoo($order, $data);

    }
    protected function generate_odoo_data($order,$trackingNumbers,$ref, $partner_id, $inv_type, $company_id, $journal_id, $date, $inv_line_ids, $currency = null): array
    {
        $country="";
        if($order->country==2 || $order->country==1){
            $country="China";
            $currency=6;
        }elseif($order->country==3){
            $country="USA";
            $currency=1;

        }

        $arr = [
//            'ref' => '',
//            'payment_reference' => @$customerInv->inv_ref,
            'partner_id' => $partner_id,
            'move_type' => $inv_type,
            'company_id' => $company_id,
            'journal_id' => $journal_id,
            'invoice_date' => $date,
            'invoice_date_due' => $date,
            'invoice_line_ids' => $inv_line_ids,
            'x_studio_tracking_ids' => $trackingNumbers,
            'x_studio_order_reference' => $ref,
            'x_studio_link' => 'https://erp.print247.us/dynamic-order-form/'.$order->id,
            'x_studio_erp_invoice_number' => $order->inv_detail->invoice_main->id,
            'x_studio_production_site' => $country,

        ];
        if ($currency) {
            $arr['currency_id'] = $currency;
        }
//        dd($arr);
        return $arr;
    }
    protected function send_to_odoo($inv, $data)
    {
        try {
            $odooAccountMoveService = new AccountMoveService();
            $response = $odooAccountMoveService->store($data);
            if (array_key_exists("result", $response)) {
                $inv->odoo_id_new = $response["result"];
                $inv->save();
                return ['status' => true, "id" => $response["result"]];
            } else {
                return ['status' => false, 'message' => $response["error"]];
            }
        } catch (\Exception $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }

    }


}
