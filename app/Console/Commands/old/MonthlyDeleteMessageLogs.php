<?php

namespace App\Console\Commands\old;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MonthlyDeleteMessageLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'monthly:delete_message_logs';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Every month delete 3rd last month and so on message logs from `twilio_messages_logs` table';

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
        $start_date = Carbon::now()->subMonths(3)->startOfMonth()->format('Y-m-d');
        DB::table('twilio_messages_logs')->where('date','<',$start_date)->delete();
        DB::table('twilio_call_logs')->where('date','<',$start_date)->delete();
        \Log::info('its monthly command to delete 3rd last month and so on message logs from `twilio_messages_logs` table');
    }
}
