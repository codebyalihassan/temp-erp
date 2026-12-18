<?php

namespace App\Console\Commands;


use App\Models\Invoice;
use App\Services\Odoo\AccountMoveService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncOdooInvoiceStatus extends Command
{

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
//    use Whatsapp;

    protected $signature = 'command:sync-odoo-invoices-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description Sync Invoice Status in Odoo';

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
        $odoo_ids = Invoice::where("odoo_id", "!=", null)->whereYear('created_at', 2026)->where('po_num','manual')->pluck("odoo_id")->toArray();
        // $odoo_ids = Invoice::where('id',34397)->pluck("odoo_id")->toArray();
        try {
            $odooAccountMoveService = new AccountMoveService();
            $response = $odooAccountMoveService->show($odoo_ids);
            if (array_key_exists("result", $response)) {
                $result = $response["result"];
                $foundIds = array_column($result, "id");
                $notFound = array_diff($odoo_ids, $foundIds);

                $groupedByState = [];
                foreach ($result as $row) {
                    $state = $row['state'] ?? null;
                    if ($state === null || $state === false) {
                        continue;
                    }
                    $groupedByState[$state][] = $row['id'];
                }

                foreach ($groupedByState as $state => $ids) {
                    DB::table('invoices')->whereIn('odoo_id', $ids)->update(['odoo_status' => $state]);
                }

                if (!empty($notFound)) {
                    DB::table('invoices')->whereIn('odoo_id', $notFound)->update(['odoo_status' => 'deleted']);
                }
            } else {
                // \Log::info($response);
            }
        } catch (\Exception $e) {
            // \Log::info($e->getMessage());
        }
    }
}
