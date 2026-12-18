<?php

namespace App\Console\Commands;

use App\DesignerPdfLog;
use App\Models\User;
use App\PackingListsCarton;
use App\Traits\ShipmentTracking;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class HoldDesignerPrgress extends Command
{
    use ShipmentTracking;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
//    use Whatsapp;

    protected $signature = 'command:hold-designer-progress';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hold Designer Progress';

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
        $lastLogs = DB::table('designer_pdf_logs as l')
            ->whereRaw('l.created_at = (
        SELECT MAX(created_at)
        FROM designer_pdf_logs
        WHERE user_id = l.user_id
    )')
            ->get();

        $holdTime = Carbon::today('America/Chicago')->setTime(5, 0, 0);
        foreach ($lastLogs as $lastLog) {

            if (in_array($lastLog->status, ["start", "resume"])) {
                $designerPdfLog = new DesignerPdfLog();
                $designerPdfLog->pdf_id = $lastLog->pdf_id;
                $designerPdfLog->user_id = $lastLog->user_id;
                $designerPdfLog->status = 'hold';
                $designerPdfLog->created_at = $holdTime;
                $designerPdfLog->updated_at = $holdTime;
                $designerPdfLog->save();
            }
        }
    }
}
