<?php

namespace App\Console\Commands;


use App\Traits\ProductionFlowSynchronization;
use Illuminate\Console\Command;

class SyncShippingAddressesToPFS extends Command
{
    use ProductionFlowSynchronization;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
//    use Whatsapp;

    protected $signature = 'command:sync-shipping-addresses-to-pfs';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description ';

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
        $this->syncToProductionFlowSystem('shipping_addresses');
    }
}
