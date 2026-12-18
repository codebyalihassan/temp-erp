<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\UsCustomerOrder;
use App\Traits\ProductionFlowSynchronization;

class SendOrdersToPFS extends Command
{

    use ProductionFlowSynchronization;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:send-order-pfs';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */

    public function handle()
    {
        $from = "2026-05-04 00:00:00";
        $order = UsCustomerOrder::whereHas('detail', function($q){
                $q->where('detail_type',1);
        })->where("job_date",">", $from)->where("new_status",3)
        ->whereNull("production_flow_system_id")
        ->orderBy("id","desc")->first();

        $this->sendOrderToProductionFlow($order->id);
    }

}
