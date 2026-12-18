<?php

namespace App\Console\Commands;


use App\EmployeProfile;
use App\Exhibition;
use App\ExhibitionDetail;
use App\Log;
use App\Models\HrmAttendance;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Illuminate\Console\Command;
use Swift_SmtpTransport;
use Swift_Mailer;
use Swift_Message;
use DateTime;

use Carbon\Carbon;
class DatabaseBackupStausChange extends Command
{
    use Whatsapp;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
//    use Whatsapp;

    protected $signature = 'command:change_status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description HeadOfficeAbsentReport';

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

        $data=\App\DatabaseBackup::all();
        foreach ($data as $dt){
            $dt->status=0;
            $dt->save();
        }


    }
}
