<?php

namespace App\Console\Commands;


use App\Http\Controllers\OdooController;
use App\Models\UsCustomerOrder;
use App\Traits\odoo;
use App\Traits\Whatsapp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendOrdersInOdoo extends Command
{
    use odoo;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
//    use Whatsapp;

    protected $signature = 'command:send-orders-in-odoo';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description Send Orders In Odoo';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $orders = UsCustomerOrder::whereNull('odoo_id_new')
            ->whereYear('job_date', 2025)
            ->whereIn(DB::raw('MONTH(job_date)'), [1, 2, 3, 4, 5, 6]) // Jan to June
            ->where('new_status', 3)
            ->whereNotIn('ship_status', [3, 5]) // ✅ correct
            ->limit(10)
            ->get();


        $ids = $orders->pluck('id');

        UsCustomerOrder::whereIn('id', $ids)->update([
            'ship_status' => 5
        ]);

        foreach($orders as $order){
            \Log::info("Sending Order: ".$order->order_ref);
            $this->sendInvoicesInOdoo($order->id);
            $order->ship_status = 3;
            $order->save();
            \Log::info("Successfully Sent Order: ".$order->order_ref);
            sleep(2);
        }
//        $date = '2023-10-14';
//        $orders = UsCustomerOrder::with('order_takingDetail')
////            ->where('id',1659)
//            ->whereNull('odoo_id')->whereDate('job_date', '>', $date)->where('country', 2)
//            ->get();
//        foreach ($orders as $order) {
//            $detail = json_decode($order->order_takingDetail[0]->invoice_detail->json);
//            if ($detail->type == 2) {
//                $product_id = 10; #Mylar Bags
//            } elseif ($detail->type == 1) {
//                $product_id = 47; #Folding Carton
//            } elseif ($detail->type == 3) {
//                $product_id = 12; #Labels & Stickers
//            } elseif ($detail->type == 4) {
//                $product_id = 13; #Rigid Boxes
//            } else {
//                $product_id = null;
//            }
//            $lines = [];
//            $order_no = $order->order_ref;
//            $newDateTimestamp = strtotime($order->job_date . " +10 days");
//            $date_planned = date('Y-m-d', $newDateTimestamp);
//            $notes = @$order->customer->company_name;
//            foreach ($order->skus as $sku) {
//                $lines[] = [0, 0, ['product_id' => $product_id, 'name' => $sku->name, 'product_qty' => $sku->qty, 'product_uom' => 1]];
//            }
//            $data = [
//                'partner_id' => 371,
//                'date_order' => $order->job_date,
//                'date_planned' => $date_planned,
//                'currency_id' => 6,
//                'company_id' => 1,
//                'picking_type_id' => 1,
//                'state' => 'draft',
//                'notes' => "<p>$notes<br>$order_no</p>",
//                'order_line' => $lines
//            ];
//            $data = ['type' => 'single', 'data' => $data];
//            $response = OdooController::storeInTable('purchase.order', $data);
//            $id = json_decode($response);
//            $order->odoo_id = $id;
//            $order->save();
//        }
    }
}
