<?php

namespace App\Console\Commands;

use App\Repositories\MobileDashboardRepository;
use Illuminate\Console\Command;

class Dashboard extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:dashboard';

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
    public function __construct(MobileDashboardRepository $mobileDashboardRepository)
    {
        parent::__construct();
        $this->mobile_repo = $mobileDashboardRepository;

    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {

        // For Active Agents
        $data= $this->mobile_repo->getActiveAgents([]);
        $this->mobile_repo->createUpdateRecord('activeagent',$data);

        // For Best Agents
        $data= $this->mobile_repo->getBestAgents([]);
        $this->mobile_repo->createUpdateRecord('bestagents',$data);

        // For Due Invoices
        $data=$this->mobile_repo->getDueInvoices([]);
        $this->mobile_repo->createUpdateRecord('dueinvoice',$data);
// For No of Queries
        $data = $this->mobile_repo->getNoOfQuries([]);
        $this->mobile_repo->createUpdateRecord('noofqury',$data);

 // For Order Form
        $data =  $this->mobile_repo->getOrderForm([]);
        $this->mobile_repo->createUpdateRecord('orderform',$data);

        // For Over Due Clients
        $data = $this->mobile_repo->getOverDueClient([]);
        $this->mobile_repo->createUpdateRecord('overdueclient', $data);
    // For Query Info
        $data =  $this->mobile_repo->getQueryInfo([]);
        $this->mobile_repo->createUpdateRecord('queryinfo',$data);
        // Invoice sale analysis (admin/reports invoice_analytics) — NOT payments
        $data = $this->mobile_repo->getInvoiceAnalysis([]);
        $this->mobile_repo->createUpdateRecord('saleanalysis', $data);

        // Received payments analysis (admin/reports sale_analytics)
        $data = $this->mobile_repo->getSaleAnalysis([]);
        $this->mobile_repo->createUpdateRecord('receivedpayment', $data);

    }
}
