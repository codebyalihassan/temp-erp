<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\OrderQrCode;
use App\Pdf;

class ProcessOrderQrCodes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'qr:process-pdf';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Get the first pdf firebaseUrl and pass to AI reader API, save QR codes to db';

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
     * @return int
     */
    public function handle()
    {
        // Get the first PDF that has a file set (assumed to be firebaseUrl)
        $pdf = Pdf::whereNotNull('file')->where('file', 'like', '%.pdf%')->orderBy("id", "desc")->where('qr_sync', '0')->first();

        if (!$pdf) {
            $this->info("No PDF found with a file.");
            return 0;
        }
        $pdf->timestamps = false;
        $pdf->update(['qr_sync' => 1]); // mark as processing
        $pdf->timestamps = true;
        $firebaseUrl = $pdf->file;
        $this->info("Processing PDF: {$firebaseUrl}");


        $response = getQrCodesFromAiFileReader($firebaseUrl);
        if ($response["status"] == "success") {
            $qrCodes = $response["data"]["qr_codes"];

            if (empty($qrCodes)) {
                $this->info("No QR codes returned from API for this PDF.");
                return;
            }


            $order = $pdf->usCustomerOrder;

            if (!$order) {
                $this->info("Order not found for PDF ID: {$pdf->id}");
                return;
            }

            $orderId  = $order->id;
            $orderRef = $order->order_ref;
            foreach ($qrCodes as $index => $qr) {
                $data = $qr['qr_data'] ?? null;

                if (!$data) {
                    $this->info("Skipping empty QR data at index {$index}");
                    continue;
                }

                $type = filter_var($data, FILTER_VALIDATE_URL) ? 'link' : 'text';

                try {
                    OrderQrCode::firstOrCreate([
                        'order_id'  => $orderId,
                        'data'      => $data,
                        'type'      => $type,
                        'order_ref' => $orderRef,
                    ]);

                    $this->info("Saved QR ID: | {$data}");
                } catch (\Exception $e) {
                    $this->error("Failed to save QR: " . $e->getMessage());
                }
            }
        }


        $this->info("Done processing PDF ID: {$pdf->id}");

        return 0;
    }
}
